<?php
namespace Solidarity\Donor\Service;

use Skeletor\Core\Validator\ValidatorException;
use Skeletor\Core\Login\Service\MagicLinkService;
use Skeletor\Translator\Service\Translator;
use Solidarity\Donor\Filter\DonorProfileData;
use Solidarity\Donor\Repository\DonorRepository;
use Skeletor\Core\TableView\Service\TableView;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\User\Service\Session;
use Solidarity\Donor\Entity\PaymentMethod;
use Solidarity\Donor\Validator\DonorDonationData;
use Solidarity\Mailer\Service\Mailer;
use Solidarity\Transaction\Entity\Transaction;
use Solidarity\Transaction\Service\Project;
use Solidarity\Transaction\Service\QrCode;
use Solidarity\Transaction\Service\Transaction as TransactionService;
use Tamtamchik\SimpleFlash\Flash;

class Donor extends TableView
{

    /**
     * @param DonorRepository $repo
     * @param Session $user
     * @param Logger $logger
     */
    public function __construct(
        DonorRepository $repo, Session $user, Logger $logger, \Solidarity\Donor\Filter\Donor $filter,
        private Mailer $mailer, private Project $project, private MagicLinkService $magicLinkService,
        private DonorProfileData $donorProfileDataFilter,
        private \Solidarity\Donor\Validator\DonorProfileData $donorProfileDataValidator,
        private DonorDonationData $donorDonationDataValidator,
        private \Solidarity\Donor\Filter\DonorDonationData $donorDonationDataFilter,
        private TransactionService $transaction, private QrCode $qrCode,
        private Translator $translator,
        \Skeletor\Core\Activity\Service\Activity $activity) {
        parent::__construct($repo, $user, $logger, $filter, activity: $activity);
    }

    public function getDonorsByProject($project)
    {
        return $this->repo->getDonorsByProject($project);
    }

    /**
     * Register a donor and send them their verification link.
     *
     * The mail is inside the transaction because a donor who never receives it has not
     * registered in any sense that matters: the row would block the address on a retry while
     * the only way in — the link — was never delivered.
     */
    public function create(array $data)
    {
        $entity = $this->getEntities(['email' => $data['email']]);
        if (count($entity)) {
            throw new \Exception('Donor already exists');
        }

        $connection = $this->repo->getEntityManager()->getConnection();
        $connection->beginTransaction();

        try {
            $entity = parent::create($data);
            $token = $this->magicLinkService->requestMagicLink($entity->email, 'donor', false);
            $this->mailer->sendDonorRegisteredMail($entity->email, $entity->firstName .' '. $entity->lastName, $token);
            $connection->commit();
        } catch (ValidatorException $e) {
            // Carries the per-field errors the form renders, so it travels untouched.
            $connection->rollBack();
            throw $e;
        } catch (\Throwable $e) {
            $connection->rollBack();
            // Info, not error: see requestLoginLink() — an Error record can take the request down.
            $this->logger->info(sprintf('Donor registration failed for %s: %s', $data['email'], $e->getMessage()));
            throw new RegistrationFailed('Donor registration could not be completed.', 0, $e);
        }

        return $entity;
    }

    /**
     * Send a magic-link login email to an existing donor.
     *
     * Silent whatever the answer — unregistered, barred, or asked again within the cooldown
     * — so the public form cannot be used to enumerate donors or to probe their status. The
     * page it posts to says "check your inbox" either way.
     *
     * The framework refusals are caught rather than avoided: MagicLinkService is where the
     * is-this-account-allowed-in question is answered, and duplicating that check here is
     * how the two entry points drifted apart in the first place.
     *
     * $markBaric: the request came from the Barič CTA, so logging in through this link also
     * ticks affectedByBarich (VerifyEmail, eligible donors only).
     * $toDonate: logging in through this link lands on the donate page.
     */
    public function requestLoginLink(string $email, bool $markBaric = false, bool $toDonate = false): void
    {
        $donor = $this->repo->findByEmail($email);
        if (!$donor) {
            $this->logger->info(sprintf('Donor login link requested for unregistered address %s', $email));
            return;
        }

        try {
            $token = $this->magicLinkService->requestMagicLink($email, 'donor', false);
        } catch (\Skeletor\Core\Login\Exception\MagicLinkThrottled) {
            $this->logger->info(sprintf('Donor login link throttled for donor %d', $donor->getId()));
            return;
        } catch (\Skeletor\Core\Login\Exception\InvalidCredentials $e) {
            $this->logger->info(sprintf('Donor login link refused for donor %d: %s', $donor->getId(), $e->getMessage()));
            return;
        }

        try {
            $this->mailer->sendDonorLoginMail($email, $donor->getDisplayName(), $token, $markBaric, $toDonate);
        } catch (\Throwable $e) {
            // Info, not error: an Error record goes to the error-notice mail handler and the
            // dated log file, and a failure in either takes the login request down with it.
            $this->logger->info(sprintf('Donor login mail failed for donor %d: %s', $donor->getId(), $e->getMessage()));
            return;
        }

        $this->logger->info(sprintf('Donor login link mailed to donor %d', $donor->getId()));
    }

    public function prepareEntities($entities)
    {
        $items = [];
        /* @var \Solidarity\Donor\Entity\Donor $donor */
        foreach ($entities as $donor) {
            $projects = [];
            foreach ($donor->projects as $project) {
                $projects[] = $project->code;
            }

            // Pledged amounts per project (from payment methods, converted to RSD)
            $pledgedByProject = [];
            foreach ($donor->paymentMethods as $pm) {
                $code = $pm->project->code;
                $amount = $pm->type !== PaymentMethod::TYPE_BANK_TRANSFER
                    ? Transaction::eurToRsd($pm->amount)
                    : $pm->amount;
                $pledgedByProject[$code] = ($pledgedByProject[$code] ?? 0) + $amount;
            }
            $pledgedParts = [];
            foreach ($pledgedByProject as $code => $amount) {
                $pledgedParts[] = $code . ' (' . number_format($amount, 0, '.', ',') . ')';
            }

            // Confirmed/paid amounts per project (from transactions)
            $paidByProject = [];
            foreach ($donor->transactions as $transaction) {
                if ($transaction->status === Transaction::STATUS_CONFIRMED || $transaction->status === Transaction::STATUS_PAID) {
                    $code = $transaction->project->code;
                    $paidByProject[$code] = ($paidByProject[$code] ?? 0) + $transaction->amount;
                }
            }
            $paidParts = [];
            foreach ($paidByProject as $code => $amount) {
                $paidParts[] = $code . ' (' . number_format($amount, 0, '.', ',') . ')';
            }

            // Payment methods display
            $methods = '';
            foreach ($donor->paymentMethods as $pm) {
                // A shared pledge keeps its total on one row; "0 EUR" on the others misleads.
                $methods .= PaymentMethod::getHrType($pm->type) . ' - '
                    . ($pm->sharedAmount && !$pm->amount
                        ? 'zajednički iznos'
                        : number_format($pm->amount, 0, '.', ',') . ' ' . PaymentMethod::getCurrency($pm->currency))
                    . '<br>';
            }

            $itemData = [
                'id' => $donor->getId(),
                'email' =>  [
                    'value' => $donor->email .' ('. implode(', ', $projects) . ')',
                    'editColumn' => true,
                ],
                'p.id' => implode(', ', $projects),
                'pledgedAmount' => implode(' | ', $pledgedParts),
                'paidAmount' => implode(' | ', $paidParts),
                'paymentMethods' => $methods,
                'status' => \Solidarity\Donor\Entity\Donor::getHrStatus($donor->status),
                'isActive' => ($donor->isActive) ? 'Da': 'Ne',
                'affectedByBarich' => match ($donor->affectedByBarich) {
                    true => 'Da',
                    false => 'Ne',
                    null => '',
                },
                'baricMailSent' => $donor->baricMailSent ? 'Da' : 'Ne',
                'createdAt' => $donor->getCreatedAt()->format('d.m.Y'),
            ];
            $items[] = [
                'columns' => $itemData,
                'id' => $donor->getId(),
            ];
        }
        return $items;
    }

    public function compileTableColumns()
    {
        $columnDefinitions = [
            ['name' => 'email', 'label' => 'Email'],
            ['name' => 'p.id', 'label' => 'Projekat', 'filterData' => $this->project->getFilterData()],
            ['name' => 'pledgedAmount', 'label' => 'Obećano'],
            ['name' => 'paidAmount', 'label' => 'Uplaćeno'],
            ['name' => 'paymentMethods', 'label' => 'Način uplate'],
            ['name' => 'status', 'label' => 'Status', 'filterData' => \Solidarity\Donor\Entity\Donor::getHrStatuses()],
            ['name' => 'isActive', 'label' => 'Aktivan', 'filterData' => [0 => 'No', 1 => 'Yes']],
            // Donor self-report from the profile; NULL = never answered (or never eligible).
            // Meant to be hidden through the table's view options - the filter keeps working
            // and the result count is the answer to "how many said yes".
            ['name' => 'affectedByBarich', 'label' => 'Barič', 'filterData' => [
                1 => 'Da', 0 => 'Ne', 'null' => 'Nije odgovoreno',
            ]],
            ['name' => 'baricMailSent', 'label' => 'Barič mail', 'filterData' => [1 => 'Da', 0 => 'Ne']],
            ['name' => 'createdAt', 'label' => 'Registrovan'],
        ];

        return $columnDefinitions;
    }

    public function getDonorCount(int $status, ?bool $isActive): int
    {
        return $this->repo->getDonorCount($status, $isActive);
    }

    public function getFilterErrors()
    {
        return $this->filter->getErrors();
    }

    public function getProfileDataFilterErrors(): array
    {
        return $this->donorProfileDataValidator->getMessages();
    }

    public function getDonationDataFilterErrors(): array
    {
        return $this->donorDonationDataValidator->getMessages();
    }

    public function updateProfileData(array $data): void
    {
        if (!$this->donorProfileDataValidator->isValid($data)) {
            throw new ValidatorException();
        }
        $filteredData = $this->donorProfileDataFilter->filter($data);
        $affectedByBarich = $filteredData['affectedByBarich'];
        // Enforced here, not only by hiding the checkbox: a hand-made POST from a donor
        // with no confirmed/paid instruction must leave the column NULL.
        if ($affectedByBarich !== null && !$this->canMarkAffectedByBarich($filteredData['id'])) {
            $affectedByBarich = null;
        }
        $this->repo->updateProfileData(
            $filteredData['id'],
            $filteredData['firstName'],
            $filteredData['lastName'],
            $affectedByBarich
        );
    }

    /**
     * The Barič application made from the profile page: a standalone yes/no, where
     * updateProfileData() carries the same answer alongside the name fields. Withdrawing
     * stores false rather than NULL, so an answered-then-withdrawn donor stays
     * distinguishable from one who never answered.
     */
    public function setAffectedByBarich(int $donorId, bool $affectedByBarich): void
    {
        // Same enforcement as updateProfileData(): eligibility is checked server-side, not
        // only by which card the template renders.
        if (!$this->canMarkAffectedByBarich($donorId)) {
            throw new \Exception('Donor is not eligible for the Barič support application.');
        }

        $this->repo->updateAffectedByBarich($donorId, $affectedByBarich);
    }

    /** Only donors with a confirmed/paid instruction see and may set the Barič checkbox. */
    public function canMarkAffectedByBarich(int $donorId): bool
    {
        return $this->repo->hasRealisedTransaction($donorId);
    }

    public function updateDonationData(array $data): void
    {
        $filteredData = $this->donorDonationDataFilter->filter($data);
        if (!$this->donorDonationDataValidator->isValid($filteredData)) {
            throw new ValidatorException();
        }
        // One total for all the chosen methods, stored so that they share a single budget.
        $filteredData['paymentData'] = PaymentMethod::splitSharedAmount(
            (int) $filteredData['amount'], (int) $filteredData['currency'], $filteredData['methods']
        );
        $filteredData['sharedAmount'] = count($filteredData['paymentData']) > 1 ? 1 : 0;
        $this->repo->updateDonationData($filteredData);
    }

    /**
     * What the donor has to send, in the instruction's own currency.
     *
     * A foreign transfer the allocator made holds dinars in `amount` and the euros in
     * `amountEur`. One staff made by hand holds the euros in `amount`, as typed. The allocator
     * never goes below its minimum, so a smaller `amount` was typed by hand as well.
     */
    private function amountToSend(Transaction $transaction): int
    {
        $isTyped = !$transaction->amountEur
            || $transaction->amount < TransactionService::MIN_TRANSACTION_DONATION_AMOUNT;
        if ($transaction->paymentType === PaymentMethod::TYPE_BANK_TRANSFER || $isTyped) {
            return $transaction->amount;
        }

        return $transaction->amountEur;
    }

    public function getInstructions(int $donorId, int $page = 1, int $perPage = 10): array
    {
        $donor = $this->repo->getById($donorId);
        if (!$donor) {
            throw new \Exception('Donor not found');
        }

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $transactions = $this->transaction->getInstructionsForDonor($donor, $offset, $perPage);
        $total = $this->transaction->getInstructionsCountForDonor($donor);
        $items = [];
        foreach ($transactions as $transaction) {
            $qr = '';
            if ($this->qrCode->canBuildFor($transaction)) {
                $qr = $this->qrCode->forTransaction($transaction);
            }
            $items[] = [
                'id' => $transaction->id,
                'beneficiaryName' => $transaction->beneficiary?->name ?? 'N/A',
                // Through the school: a beneficiary has no city of their own. School-less (MSPR)
                // beneficiaries, and any school without one, fall back to Beograd.
                'city' => $transaction->beneficiary?->school?->city?->name ?: 'Beograd',
                'amount' => number_format($this->amountToSend($transaction), 0),
                'currency' => $transaction->getDisplayCurrency(),
                'referenceCode' => $transaction->getReferenceCode(),
                'createdAt' => $transaction->getCreatedAt()->format('d.m.Y'),
                'expiresAt' => $transaction->status === Transaction::STATUS_NEW ?
                    $transaction->getExpiryDate()->format('d.m.Y h:i') :
                    null,
                // The label is rendered client-side but authored here, so it goes through the
                // PHP Translator rather than the JS one. On the default locale the service has
                // no language set and translate() is a pass-through, returning the Serbian source.
                'status' => [
                    'label' => $this->translator->translate(Transaction::getHrStatus($transaction->status)),
                    'value' => $transaction->status,
                ],
                'projectId' => $transaction->project->id,
                'paymentType' => $transaction->paymentType,
                // Withheld once the instruction can no longer be paid; the reference code
                // stays so the donor can still match it against their bank statement.
                'accountNumber' => $transaction->isPayable() ? $transaction->accountNumber : null,
                // Where a foreign transfer goes: IBAN, SWIFT and so on, as free text. It has no
                // accountNumber. Withheld for the same reason.
                'paymentDetails' => $transaction->isPayable() ? ($transaction->instructions ?: null) : null,
                'qrCode' => $qr
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * On-demand donation: match beneficiaries to the donor's chosen projects and payment
     * types and create instructions now. Returns the total RSD allocated (0 when nothing
     * currently matches the donor's criteria).
     */
    public function createTransaction(array $data): int
    {
        $filteredData = $this->donorDonationDataFilter->filter($data);
        if (!$this->donorDonationDataValidator->isValid($filteredData)) {
            throw new ValidatorException();
        }

        $donor = $this->repo->getById($filteredData['donorId']);
        if (!$donor) {
            throw new \Exception('Donor not found');
        }

        // project === -1 means "every project"; otherwise the single chosen one.
        $projects = $filteredData['project'] === -1
            ? $this->project->getEntities()
            : array_values(array_filter([$this->project->getById($filteredData['project'])]));

        // One total in RSD, offered to every chosen payment type and shared between them.
        $totalRsd = $filteredData['currency'] === PaymentMethod::CURRENCY_EUR
            ? Transaction::eurToRsd((int) $filteredData['amount'])
            : (int) $filteredData['amount'];
        $budgets = array_fill_keys($filteredData['methods'], $totalRsd);

        $allocated = $this->transaction->createForDonor($donor, $projects, $budgets, $filteredData['methods']);
        if ($allocated === 0) {
            $types = array_keys($budgets);
            // Each rung isolates exactly one variable, so the message names the real blocker.
            // The donor is passed only on the last one — with it, the project and payment-type
            // rungs would also be answering "is this donor eligible", and report the wrong cause.
            if (!$this->transaction->hasUnmetNeeds()) {
                throw new NoNeedsException('Trenutno ne postoje potrebe.');
            }
            if (!$this->transaction->hasUnmetNeeds(null, $projects)) {
                throw new NoNeedsException('Trenutno ne postoje potrebe za izabrani pravac podrške.');
            }
            if (!$this->transaction->hasUnmetNeeds(null, $projects, $types)) {
                throw new NoNeedsException('Trenutne potrebe ne mogu da se pokriju izabranim načinom plaćanja.');
            }
            if (!$this->transaction->hasUnmetNeeds($donor, $projects, $types)) {
                throw new NoNeedsException(
                    'Trenutne potrebe ne odgovaraju vašem profilu: ili ste dostigli godišnji limit '
                    . 'po osobi, ili se vaše opredeljenje (škole/fakulteti) ne poklapa sa trenutnim potrebama.'
                );
            }
            // needs exist and match — the blocker is amount-side (per-type minimum, or the
            // 10.000 minSlice once the total passes 100.000)
            throw new NoNeedsException('Uneti iznos je premali za kreiranje instrukcije.');
        }

        return $allocated;
    }

}