<?php
namespace Solidarity\Transaction\Service;

use Skeletor\Core\Filter\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Solidarity\Beneficiary\Entity\Beneficiary;
use Solidarity\Beneficiary\Entity\PaymentMethod;
use Solidarity\Donor\Entity\Donor;
use Solidarity\Period\Entity\Period;
use Solidarity\Transaction\Service\Project as ProjectService;
use Solidarity\Transaction\Entity\Project;
use Solidarity\Transaction\Entity\Transaction as TransactionEntity;
use Solidarity\Transaction\Repository\TransactionRepository;
use Solidarity\Beneficiary\Repository\BeneficiaryRepository;
use Solidarity\Period\Repository\PeriodRepository;
use Skeletor\Core\TableView\Service\TableView;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\User\Service\Session;
use Solidarity\Transaction\Filter\Transaction as TransactionFilter;

class Transaction extends TableView
{
    const MIN_TRANSACTION_DONATION_AMOUNT = 500;

    /**
     * @param TransactionRepository $repo
     * @param Session $user
     * @param Logger $logger
     */
    public function __construct(
        TransactionRepository $repo, Session $user, Logger $logger, TransactionFilter $filter, private ProjectService $project,
        private BeneficiaryRepository $beneficiaryRepo, private PeriodRepository $periodRepo, private \Solidarity\Period\Service\Period $period,
        \Skeletor\Core\Activity\Service\Activity $activity) {
        parent::__construct($repo, $user, $logger, $filter, activity: $activity);
    }

    /**
     * A delegate sees only transactions of beneficiaries they work with - every beneficiary
     * of their schools, plus school-less ones assigned to them directly. The rule itself
     * lives in BeneficiaryRepository::addDelegateScope(); TransactionRepository applies it to
     * its `b` (beneficiary) join.
     */
    public function fetchTableData(
        $search, $filter, $offset, $limit, $order, $uncountableFilter = null, $idsToInclude = [], $idsToExclude = []
    ) {
        $uncountableFilter = $this->scopeToLoggedInDelegate($uncountableFilter ?? []);

        return parent::fetchTableData($search, $filter, $offset, $limit, $order, $uncountableFilter, $idsToInclude, $idsToExclude);
    }

    /** Same scope for the total as for the page, or a delegate's pager counts the whole network. */
    public function getTotalCount(array $uncountableFilter = [])
    {
        return parent::getTotalCount($this->scopeToLoggedInDelegate($uncountableFilter));
    }

    private function scopeToLoggedInDelegate(array $uncountableFilter): array
    {
        if ($this->getUserSession()->getLoggedInEntityType() === 'delegate') {
            $uncountableFilter[BeneficiaryRepository::DELEGATE_SCOPE] = (int) $this->getUserSession()->getLoggedInUserId();
        }

        return $uncountableFilter;
    }

    /**
     * May the logged-in user act on this transaction at all?
     *
     * Anyone who is not a delegate is unrestricted — staff and admins work across the whole
     * network. A delegate is confined to transactions of beneficiaries they own.
     *
     * Every write endpoint has to ask this. Filtering the list decides what is *shown*; an id
     * posted straight to updateStatus is never shown to anybody.
     */
    public function isAccessibleToLoggedInUser(int $transactionId): bool
    {
        if ($this->getUserSession()->getLoggedInEntityType() !== 'delegate') {
            return true;
        }

        return $this->repo->belongsToDelegate($transactionId, (int) $this->getUserSession()->getLoggedInUserId());
    }

    /**
     * First payment method the beneficiary accepts from $types, or null when none match.
     * Shared by the allocator and hasUnmetNeeds() so "can this beneficiary be paid" is
     * answered in exactly one place.
     *
     * @param int[] $types donor payment types, in no particular order
     */
    private function findPaymentMethod(Beneficiary $beneficiary, array $types): ?PaymentMethod
    {
        foreach ($beneficiary->paymentMethods as $pm) {
            if (in_array($pm->type, $types, true)) {
                return $pm;
            }
        }

        return null;
    }

    /**
     * The donor's school/uni preference (MSP only). Cheap — no queries beyond the
     * beneficiary's school/type it already needs.
     */
    private function matchesDonorPreference(Donor $donor, Project $project, Beneficiary $beneficiary): bool
    {
        if ($project->code !== 'MSP') {
            return true;
        }

        // School types 9 and 17 are universities.
        $isUni = in_array($beneficiary->school->type->id ?? null, [9, 17], true);
        if ($donor->wantsToDonateTo === Donor::DONATE_TO_SCHOOL && $isUni) {
            return false;
        }

        return !($donor->wantsToDonateTo === Donor::DONATE_TO_UNI && !$isUni);
    }

    /**
     * Is there at least one beneficiary in a processing period with an uncovered need that
     * this donor could actually be matched to? Gates the donor's on-demand donation button.
     *
     * Every argument narrows the question with the same gate the allocator applies:
     *   hasUnmetNeeds()                            — anyone, anywhere (global "are we open")
     *   hasUnmetNeeds($donor)                      — plus the donor's school/uni preference
     *                                                and their remaining per-person cap
     *   hasUnmetNeeds($donor, $projects)           — plus: only in these projects
     *   hasUnmetNeeds($donor, $projects, $types)   — plus: payable by these payment types
     *
     * The last form answers exactly what createForDonor() will do, so it's the one to use
     * when explaining a zero allocation. Short-circuits on the first hit.
     *
     * @param Project[] $projects  empty means every project
     * @param int[]     $paymentTypes  empty means any payment type
     */
    public function hasUnmetNeeds(?Donor $donor = null, array $projects = [], array $paymentTypes = []): bool
    {
        $projectIds = [];
        foreach ($projects as $project) {
            $projectIds[$project->getId()] = true;
        }

        foreach ($this->periodRepo->fetchProcessing() as $period) {
            if ($projectIds && !isset($projectIds[$period->project->getId()])) {
                continue;
            }

            foreach ($this->beneficiaryRepo->fetchByPeriod($period->getId()) as $beneficiary) {
                $received = $this->repo->getSumAmountForBeneficiary($beneficiary, null, $period);
                if ($beneficiary->getAmountForPeriod($period) - $received <= self::MIN_TRANSACTION_DONATION_AMOUNT) {
                    continue;
                }
                if ($paymentTypes && !$this->findPaymentMethod($beneficiary, $paymentTypes)) {
                    continue;
                }
                if ($donor === null) {
                    return true;
                }
                if (!$this->matchesDonorPreference($donor, $period->project, $beneficiary)) {
                    continue;
                }
                // Last — it's the only gate here that costs a query per candidate.
                if ($this->repo->getRemainingPerPersonLimit($donor, $beneficiary) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getSumAmountForBeneficiary(Beneficiary $beneficiary, ?Project $project = null, ?Period $period = null) {
        return $this->repo->getSumAmountForBeneficiary($beneficiary, $project, $period);
    }

    /**
     * CONFIRMED and PAID only — money that actually arrived, for reporting to a person.
     *
     * Not interchangeable with getSumAmountForBeneficiary() above: that one also counts NEW
     * and WAITING_CONFIRMATION because they still reserve budget, which is what the allocator
     * needs and the opposite of what a "received so far" figure should say.
     */
    public function getRealisedSumForBeneficiary(Beneficiary $beneficiary, ?Project $project = null, ?Period $period = null): int
    {
        return $this->repo->getRealisedSumForBeneficiary($beneficiary, $project, $period);
    }

    public function getTotalNetworkedAmount(): int
    {
        return $this->repo->getTotalNetworkedAmount();
    }

    public function getPaidSumAmountForDonorPerProject(Donor $donor, Project $project, ?int $paymentType = null)
    {
        return $this->repo->getPaidSumAmountForDonorPerProject($donor, $project, $paymentType);
    }

    public function getPaidSumAmountForDonor(Donor $donor): int
    {
        return $this->repo->getPaidSumAmountForDonor($donor);
    }

    public function getTransactionCountForDonor(Donor $donor): int
    {
        return $this->repo->getTransactionCountForDonor($donor);
    }

    /**
     * @return TransactionEntity[]
     */
    public function getInstructionsForDonor(Donor $donor, int $offset, int $limit): array
    {
        return $this->repo->getInstructionsForDonor($donor, $offset, $limit);
    }

    public function getInstructionsCountForDonor(Donor $donor): int
    {
        return $this->repo->getInstructionsCountForDonor($donor);
    }

    private const LOCKED_STATUSES = [
        TransactionEntity::STATUS_CONFIRMED,
        TransactionEntity::STATUS_CANCELLED,
        TransactionEntity::STATUS_EXPIRED,
        TransactionEntity::STATUS_PAID,
    ];

    private const VALID_TARGET_STATUSES = [
        TransactionEntity::STATUS_CONFIRMED,
        TransactionEntity::STATUS_CANCELLED,
    ];

    public function updateStatus(int $id, int $newStatus): void
    {
        if (!in_array($newStatus, self::VALID_TARGET_STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid target status.');
        }

        $transaction = $this->repo->getById($id);
        if (!$transaction) {
            throw new \Exception('Transaction not found.');
        }

        if (in_array($transaction->status, self::LOCKED_STATUSES, true)) {
            throw new \Exception(sprintf(
                'Status "%s" ne moze biti promenjen.',
                TransactionEntity::getHrStatus($transaction->status)
            ));
        }

        $this->repo->updateField('status', $newStatus, $id);
    }

    public function getTransactionsBySchool($schoolId)
    {
        return $this->repo->getTransactionsBySchool($schoolId);
    }

    public function getRemainingPerPersonLimit($donor, $beneficiary): int
    {
        return $this->repo->getRemainingPerPersonLimit($donor, $beneficiary);
    }

    /**
     * Allocate $amount (RSD) from $donor to the beneficiaries of a single $period in one
     * $project, paying through $paymentType, until the leftover drops below the minimum.
     * Beneficiaries are served in lowest-share-of-target order. For pledges over 100k the
     * minimum slice rises to 10,000 RSD so large donors don't generate a flood of tiny
     * instructions. Returns the total RSD allocated.
     */
    public function allocateAmount(Donor $donor, Project $project, int $amount, Period $period, int $paymentType): int
    {
        $minSlice = $amount > 100000 ? 10000 : self::MIN_TRANSACTION_DONATION_AMOUNT;
        if ($amount < $minSlice) {
            return 0;
        }

        $totalAllocated = 0;
        foreach ($this->beneficiaryRepo->fetchByPeriod($period->id) as $beneficiary) {
            $result = $this->allocateToBeneficiary(
                $donor, $project, $period, $beneficiary, [$paymentType => $amount], $minSlice
            );
            if ($result['amount'] > 0) {
                $amount -= $result['amount'];
                $totalAllocated += $result['amount'];
                if ($amount < $minSlice) {
                    break;
                }
            }
        }

        return $totalAllocated;
    }

    /**
     * On-demand donor allocation: the donor picks $projects and per-payment-type RSD
     * $budgets, and we create instructions to the matching beneficiaries right now.
     *
     * A beneficiary matches when it is registered in one of the $projects' **processing**
     * periods (the ones open for transaction creation — `active` only lets delegates add
     * beneficiaries), has a payment method of a type the donor is funding (and that type
     * still has budget), and still has an unmet need for that period. Donor-triggered and
     * one-time — same period set as the cron, just initiated on demand instead of scheduled.
     *
     * Distribution stays balanced two ways:
     *  - across projects: a round-robin gives one allocation to each project per pass;
     *  - across beneficiaries: fetchByPeriod returns them least-funded-first and the
     *    cursor advances each pass, so each pass hits a different beneficiary. The
     *    per-person yearly cap limits how much any one beneficiary takes.
     *
     * $budgets is a single per-type pool shared across all selected projects; each
     * allocation decrements the type it actually used.
     *
     * @param Project[] $projects donor-selected projects
     * @param array<int,int> $budgets RSD available per payment type ([type => rsd])
     * @param int[] $sharedTypes types whose budget is one and the same total
     * @return int total RSD allocated
     */
    public function createForDonor(Donor $donor, array $projects, array $budgets, array $sharedTypes = []): int
    {
        $minSlice = self::availableBudget($budgets, $sharedTypes) > 100000 ? 10000 : self::MIN_TRANSACTION_DONATION_AMOUNT;
        $budgets = array_filter($budgets, static fn($rsd) => $rsd >= $minSlice);
        if (!$budgets || !$projects) {
            return 0;
        }

        // One ordered candidate queue per project over its PROCESSING periods.
        $queues = [];
        foreach ($projects as $project) {
            $candidates = [];
            foreach ($project->periods as $period) {
                if (!$period->processing) {
                    continue;
                }
                foreach ($this->beneficiaryRepo->fetchByPeriod($period->id) as $beneficiary) {
                    $candidates[] = ['period' => $period, 'beneficiary' => $beneficiary];
                }
            }
            if ($candidates) {
                $queues[] = ['project' => $project, 'candidates' => $candidates, 'cursor' => 0];
            }
        }

        $totalAllocated = 0;

        while ($queues && self::availableBudget($budgets, $sharedTypes) >= $minSlice) {
            $allocatedThisPass = false;

            foreach (array_keys($queues) as $qi) {
                $result = ['type' => null, 'amount' => 0];
                // Advance this project's cursor until we allocate or run out of candidates.
                while ($queues[$qi]['cursor'] < count($queues[$qi]['candidates'])) {
                    $candidate = $queues[$qi]['candidates'][$queues[$qi]['cursor']];
                    $queues[$qi]['cursor']++;
                    $result = $this->allocateToBeneficiary(
                        $donor, $queues[$qi]['project'], $candidate['period'], $candidate['beneficiary'],
                        $budgets, $minSlice, manual: true
                    );
                    if ($result['amount'] > 0) {
                        break;
                    }
                }

                if ($result['amount'] > 0) {
                    $budgets = self::spend($budgets, $result['type'], $result['amount'], $sharedTypes);
                    $totalAllocated += $result['amount'];
                    $allocatedThisPass = true;
                }

                if ($queues[$qi]['cursor'] >= count($queues[$qi]['candidates'])) {
                    unset($queues[$qi]); // project exhausted
                }
            }

            if (!$allocatedThisPass) {
                break;
            }
        }

        return $totalAllocated;
    }

    /**
     * Allocate a donor's per-project pledges across all $projects in a balanced way: each
     * project keeps its own pledged budget (PaymentMethod.amount minus what the donor already
     * paid into that project), and a round-robin gives one beneficiary allocation to each
     * project per pass, so projects progress together instead of one draining first. Money
     * never moves between projects. Beneficiaries are served in lowest-share-of-target order,
     * capped by the per-person yearly limit.
     *
     * @param Project[] $projects all projects to consider (those the donor has not pledged to are skipped)
     * @return int total RSD allocated
     */
    public function createBalancedForDonor(Donor $donor, array $projects): int
    {
        // One track per project the donor pledged to: remaining budget per payment type
        // plus an ordered beneficiary cursor over the project's processing periods.
        $tracks = [];
        foreach ($projects as $project) {
            $budgets = [];
            // Types whose pledges share one total: pledged and spent are pooled across them.
            $sharedTypes = $donor->getSharedPaymentTypes($project);
            $sharedRemaining = 0;
            foreach ($sharedTypes as $type) {
                $sharedRemaining -= $this->repo->getPaidSumAmountForDonorPerProject($donor, $project, $type);
            }
            foreach ($donor->getPaymentMethodsForProject($project) as $pm) {
                // Two kinds of pledge reach the cron, and nothing else does.
                //
                //   monthly            — a standing instruction. Spend is counted over the last
                //                        30 days, so it replenishes and never runs out.
                //   allocateUntilSpent — a lump sum still owed from the legacy app, where a
                //                        one-time pledge was spread across instructions
                //                        automatically. Spend is counted over all time, so it
                //                        drains once and then stops on its own.
                //
                // Anything else is not the cron's business: one-time giving is initiated by the
                // donor from their profile and goes through createForDonor() with the amounts
                // they chose at that moment. This gate was missing entirely, so the cron read
                // every payment method a donor had — including rows the admin donor form
                // creates with `(int) ($row['monthly'] ?? 0)` when the box is left unchecked.
                if (!$pm->monthly && !$pm->allocateUntilSpent) {
                    continue;
                }

                $pledgedRsd = $pm->type === PaymentMethod::TYPE_BANK_TRANSFER
                    ? $pm->amount
                    : TransactionEntity::eurToRsd($pm->amount);
                if (in_array($pm->type, $sharedTypes, true)) {
                    $sharedRemaining += $pledgedRsd;
                    continue;
                }
                $remaining = $pledgedRsd - $this->repo->getPaidSumAmountForDonorPerProject($donor, $project, $pm->type);
                if ($remaining >= self::MIN_TRANSACTION_DONATION_AMOUNT) {
                    $budgets[$pm->type] = ($budgets[$pm->type] ?? 0) + $remaining;
                }
            }
            if ($sharedRemaining >= self::MIN_TRANSACTION_DONATION_AMOUNT) {
                $budgets += array_fill_keys($sharedTypes, $sharedRemaining);
            }
            if (!$budgets) {
                continue;
            }

            $candidates = [];
            foreach ($project->periods as $period) {
                if (!$period->processing) {
                    continue;
                }
                foreach ($this->beneficiaryRepo->fetchByPeriod($period->id) as $beneficiary) {
                    $candidates[] = ['period' => $period, 'beneficiary' => $beneficiary];
                }
            }
            if (!$candidates) {
                continue;
            }

            $minSlice = self::availableBudget($budgets, $sharedTypes) > 100000 ? 10000 : self::MIN_TRANSACTION_DONATION_AMOUNT;
            $tracks[] = [
                'project' => $project, 'budgets' => $budgets, 'candidates' => $candidates, 'cursor' => 0, 'minSlice' => $minSlice,
                'sharedTypes' => $sharedTypes,
            ];
        }

        $totalAllocated = 0;

        while ($tracks) {
            $allocatedThisPass = false;

            foreach (array_keys($tracks) as $ti) {
                $result = ['type' => null, 'amount' => 0];
                while ($tracks[$ti]['cursor'] < count($tracks[$ti]['candidates'])) {
                    $candidate = $tracks[$ti]['candidates'][$tracks[$ti]['cursor']];
                    $tracks[$ti]['cursor']++;
                    $result = $this->allocateToBeneficiary(
                        $donor, $tracks[$ti]['project'], $candidate['period'], $candidate['beneficiary'],
                        $tracks[$ti]['budgets'], $tracks[$ti]['minSlice']
                    );
                    if ($result['amount'] > 0) {
                        break;
                    }
                }

                if ($result['amount'] > 0) {
                    $tracks[$ti]['budgets'] = self::spend(
                        $tracks[$ti]['budgets'], $result['type'], $result['amount'], $tracks[$ti]['sharedTypes']
                    );
                    $totalAllocated += $result['amount'];
                    $allocatedThisPass = true;
                }

                // Drop the track once it is out of beneficiaries or out of usable budget.
                $hasBudget = false;
                foreach ($tracks[$ti]['budgets'] as $budget) {
                    if ($budget >= $tracks[$ti]['minSlice']) {
                        $hasBudget = true;
                        break;
                    }
                }
                if (!$hasBudget || $tracks[$ti]['cursor'] >= count($tracks[$ti]['candidates'])) {
                    unset($tracks[$ti]);
                }
            }

            if (!$allocatedThisPass) {
                break;
            }
        }

        return $totalAllocated;
    }

    /**
     * Money left across all types. Types that share a total each hold the whole of it, so it
     * is counted once.
     *
     * @param array<int,int> $budgets RSD keyed by payment type
     * @param int[] $sharedTypes
     */
    private static function availableBudget(array $budgets, array $sharedTypes): int
    {
        $shared = array_intersect_key($budgets, array_flip($sharedTypes));

        return array_sum(array_diff_key($budgets, $shared)) + ($shared ? max($shared) : 0);
    }

    /**
     * Take an allocation off the type used, and off every type sharing its total.
     *
     * @param array<int,int> $budgets RSD keyed by payment type
     * @param int[] $sharedTypes
     * @return array<int,int>
     */
    private static function spend(array $budgets, int $type, int $amount, array $sharedTypes): array
    {
        foreach (in_array($type, $sharedTypes, true) ? $sharedTypes : [$type] as $affected) {
            if (isset($budgets[$affected])) {
                $budgets[$affected] -= $amount;
            }
        }

        return $budgets;
    }

    /**
     * Create a single transaction allocating to one beneficiary, applying the cron's
     * constraints (donor school/uni choice, payment-type match, beneficiary remaining for
     * the period, and the per-person yearly cap). The beneficiary is paid through the first
     * of its payment methods whose type still has budget in $typeBudgets (type => available RSD).
     *
     * No instruction is ever created below MIN_TRANSACTION_DONATION_AMOUNT, whichever of the
     * three constraints turns out to be the binding one.
     *
     * @param array<int,int> $typeBudgets available RSD keyed by payment type
     * @param int $minSlice a type must have at least this much budget to be used (the 10k rule for large donors)
     * @param bool $manual true when the donor triggered this themselves (one-time action) rather than the cron
     * @return array{type: int|null, amount: int} the type used and RSD allocated, or amount 0 when skipped
     */
    private function allocateToBeneficiary(
        Donor $donor, Project $project, Period $period, Beneficiary $beneficiary, array $typeBudgets,
        int $minSlice = self::MIN_TRANSACTION_DONATION_AMOUNT, bool $manual = false
    ): array {
        $skip = ['type' => null, 'amount' => 0];

        if (!$this->matchesDonorPreference($donor, $project, $beneficiary)) {
            return $skip;
        }

        // A type is usable only while it still holds at least $minSlice.
        $affordableTypes = array_keys(array_filter($typeBudgets, static fn($rsd) => $rsd >= $minSlice));
        $beneficiaryPM = $this->findPaymentMethod($beneficiary, $affordableTypes);
        if (!$beneficiaryPM) {
            return $skip;
        }
        $paymentType = $beneficiaryPM->type;

        $receivedSoFar = $this->repo->getSumAmountForBeneficiary($beneficiary, $project, $period);
        $beneficiaryRemaining = $beneficiary->getAmountForPeriod($period) - $receivedSoFar;
        if ($beneficiaryRemaining <= self::MIN_TRANSACTION_DONATION_AMOUNT) {
            return $skip;
        }

        $perPersonRemaining = $this->repo->getRemainingPerPersonLimit($donor, $beneficiary);
        if ($perPersonRemaining <= 0) {
            return $skip;
        }

        $transactionAmount = min($typeBudgets[$paymentType], $beneficiaryRemaining, $perPersonRemaining);

        // The three constraints are each checked against the floor on their own, but their
        // minimum can still land under it — most often when the per-person cap leaves a
        // sliver. Asking someone to make a 200 RSD bank transfer costs them more effort
        // than it delivers, so skip and let the next candidate have the budget.
        if ($transactionAmount < self::MIN_TRANSACTION_DONATION_AMOUNT) {
            return $skip;
        }

        $accountNumber = null;
        $instructions = null;
        $amountEur = 0;
        if ($paymentType === PaymentMethod::TYPE_BANK_TRANSFER) {
            $accountNumber = $beneficiaryPM->accountNumber;
        } else {
            $amountEur = TransactionEntity::rsdToEur($transactionAmount);
            $instructions = $beneficiaryPM->wireInstructions;
        }

        try {
            $this->create([
                'donor' => $donor->id,
                'project' => $project->id,
                'amount' => $transactionAmount,
                'amountEur' => $amountEur,
                'period' => $period->id,
                'comment' => '',
                'status' => TransactionEntity::STATUS_NEW,
                'beneficiary' => $beneficiary->id,
                'paymentType' => $paymentType,
                'accountNumber' => $accountNumber,
                'instructions' => $instructions,
                'manual' => $manual,
                // Allocator-generated, not a form submission — CSRF was already validated
                // upstream (cron has no request; the donor's on-demand form is CSRF-checked
                // in DonorDonationData). Without this the Transaction validator rejects it.
                'skipCsrf' => true,
                // The allocator already matched donor↔beneficiary by the donor's chosen
                // payment types; skip the validator's persisted-payment-method check, which
                // doesn't apply to on-demand donations (the choice is on the form).
                'skipDonorPaymentCheck' => true,
            ]);
        } catch (\Skeletor\Core\Validator\ValidatorException $e) {
            // One beneficiary failing transaction validation must not abort the whole run.
            // The real reason lives on the Transaction validator (parseErrors), not the
            // donation validator the caller reads — so log it here with full context.
            $this->logger->warning(sprintf(
                'Skipped transaction (donor %d, beneficiary %d, project %d, period %d, type %d): %s',
                $donor->id, $beneficiary->id, $project->id, $period->id, $paymentType,
                json_encode($this->parseErrors())
            ));
            return $skip;
        }

        return ['type' => $paymentType, 'amount' => $transactionAmount];
    }

    public function prepareEntities($entities)
    {
        $items = [];
        /* @var \Solidarity\Transaction\Entity\Transaction $transaction */
        foreach ($entities as $transaction) {
            // donor/beneficiary may be null after GDPR redaction — show a placeholder.
            $beneficiaryName = $transaction->beneficiary?->name ?? 'N/A';
            if ($transaction->beneficiary?->school) {
                $beneficiaryName .= '<br />' . $transaction->beneficiary->school->name
                    . '<br />' . $transaction->beneficiary->school->city->name;
            }
            $instructions = $transaction->instructions ?? $transaction->accountNumber;
            if (!$instructions) {
                $instructions = PaymentMethod::getHrType($transaction->paymentType);
            }

            $itemData = [
                'id' => $transaction->getId(),
                'accountNumber' =>  [
                    'value' => $instructions,
                    // Not for delegates: /transaction/form/* is staff and admin only now, so
                    // offering them the link would be a menu item that bounces them. They act
                    // on transactions through the status controls, which is the whole of what
                    // they need — see permissions transaction.edit vs transaction.edit_status.
                    'editColumn' => $this->getUserSession()->getLoggedInEntityType() !== 'delegate',
                ],
                // @TODO find a clean way to translate
                'status' => \Solidarity\Transaction\Entity\Transaction::getHrStatuses()[$transaction->status],
                'amountEur' => number_format($transaction->amountEur, 0),
                'amount' => number_format($transaction->amount, 0),
                'email' => $transaction->donor
                    ? $transaction->donor->firstName . ' ' . $transaction->donor->lastName . '<br />' . $transaction->donor->email
                    : 'N/A',
                'name' => $beneficiaryName,
                'project' => $transaction->project->code,
                'period' => $transaction->period->getLabel(),
                'createdAt' => $transaction->getCreatedAt()->format('d.m.Y'),
            ];
            $items[] = [
                'columns' => $itemData,
                'id' => $transaction->getId(),
            ];
        }
        return $items;
    }

    public function compileTableColumns()
    {
        // @TODO add filter per school, search per donor/educator details
        $columnDefinitions = [
            ['name' => 'email', 'label' => 'Donator'],
            ['name' => 'name', 'label' => 'Oštećeni'],
            ['name' => 'accountNumber', 'label' => 'Br računa'],
            ['name' => 'amount', 'label' => 'Iznos <br /> (RSD)'],
            ['name' => 'amountEur', 'label' => 'Iznos <br /> (EUR)'],
            ['name' => 'status', 'label' => 'Status', 'filterData' => \Solidarity\Transaction\Entity\Transaction::getHrStatuses()],
            ['name' => 'project', 'label' => 'Projekat', 'filterData' => $this->project->getFilterData()],
            ['name' => 'period', 'label' => 'Period', 'filterData' => $this->period->getFilterData()],
            ['name' => 'createdAt', 'label' => 'Datum'],
        ];

        return $columnDefinitions;
    }

    public function compileXlsxTransactionList($transactions, $school)
    {
        $spreadsheet = new Spreadsheet();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->getSpreadsheet()->getProperties()
            ->setCreator("MS")
            ->setLastModifiedBy("MS");
        $writer->getSpreadsheet()->getDefaultStyle()->getAlignment()->setWrapText(true);
        $sheet = $writer->getSpreadsheet()->getActiveSheet();

        $sheet->getCell('A1')->setValue('#');
        $sheet->getCell('B1')->setValue('Ime oštećenog');
        $sheet->getCell('C1')->setValue('Iznos');
        $sheet->getCell('D1')->setValue('Broj računa');
        $sheet->getCell('E1')->setValue('Izaberi status');
        foreach (['A', 'B', 'C', 'D', 'E'] as $letter) {
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }
        $sheet->getColumnDimension('E')->setAutoSize(false);
        $sheet->getColumnDimension('E')->setWidth(20);
        $row = 2;
        foreach ($transactions as $transaction) {
            $row++;
            $sheet->getCell('A' . $row)->setValue($transaction->id);
            $sheet->getCell('B' . $row)->setValue($transaction->name);
            $sheet->getCell('C' . $row)->setValue($transaction->amount);
            $sheet->getCell('D' . $row)->setValue($transaction->accountNumber .' ');

            $sheet->getCell('E'.$row)->getDataValidation()
                ->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST)
                ->setAllowBlank(false)
                ->setShowInputMessage(true)
                ->setPrompt('Izaberi status')
                ->setShowDropDown(true)
                ->setShowErrorMessage(true)
                ->setFormula1('"Plaćeno,Neplaćeno"');
            $sheet->getCell('E'.$row)->getStyle()
                ->getBorders()
                ->getOutline()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THICK)
                ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_BLACK));
        }
        $filePath = DATA_PATH . sprintf('/lists/%s.xlsx', self::listFileName($school));
        $writer->save($filePath);

        return $filePath;
    }

    /**
     * Turn a school name into a filename that cannot escape data/lists.
     *
     * Spaces come out so the emailed attachment name survives mail clients; everything
     * that is not a letter or a digit comes out too, so a name containing a slash or a
     * ".." cannot steer the write anywhere else. Serbian diacritics are letters under
     * \p{L} and are kept, which is what the existing files in data/lists already look
     * like — this narrows the allowed characters, it does not rename anything.
     */
    private static function listFileName(string $school): string
    {
        $name = preg_replace('/[^\p{L}\p{N}]+/u', '', $school) ?? '';

        // Invalid UTF-8 makes preg_replace return null, and a name of only punctuation
        // reduces to nothing; either way an empty name would write "/lists/.xlsx".
        return $name !== '' ? $name : 'lista';
    }
}