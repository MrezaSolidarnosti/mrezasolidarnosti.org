<?php

namespace Solidarity\Backend\Blocks\BlockViewFilters;

use Skeletor\ContentEditor\Contracts\BlockViewFilterInterface;
use Solidarity\Donor\Entity\PaymentMethod;
use Solidarity\Frontend\Service\Session;
use Solidarity\Transaction\Entity\Transaction as TransactionEntity;
use Solidarity\Transaction\Service\Transaction;

class Donate implements BlockViewFilterInterface
{
    public function __construct(
        protected Session $session, private Transaction $transaction
    )
    {

    }

    public function filter(array $data): array
    {
        $data['existingProjectId'] = null;
        $data['existingPledges'] = [];
        $data['hasUnmetNeeds'] = false;
        if (!$this->session->isDonor()) {
            return $data;
        }

        $donor = $this->session->getUser();
        if (!$donor) {
            return $data;
        }
        $data['hasUnmetNeeds'] = $this->transaction->hasUnmetNeeds($donor);

        $paymentMethodsByProject = [];
        foreach ($donor->paymentMethods as $paymentMethod) {
            $paymentMethodsByProject[$paymentMethod->project->getId()][] = $paymentMethod;
        }

        $projectIds = array_keys($paymentMethodsByProject);
        if (count($projectIds) === 0) {
            return $data;
        }

        $data['existingProjectId'] = count($projectIds) === 1 ? $projectIds[0] : -1;
        $representativeProjectId = $projectIds[0];

        // Per project, because the page has a card per project: a donor pledged to both still
        // has to find their own amount behind the one card there is.
        foreach ($paymentMethodsByProject as $projectId => $paymentMethods) {
            [$amount, $currency] = $this->total($paymentMethods);
            $data['existingPledges'][$projectId] = [
                'methods' => array_values(array_unique(array_map(static fn ($pm) => $pm->type, $paymentMethods))),
                'amount' => $amount,
                'currency' => $currency,
            ];
        }

        $data['existingProjectName'] = $data['existingProjectId'] === -1
            ? 'Oba pravca podrške'
            : $paymentMethodsByProject[$representativeProjectId][0]->project->name;

        return $data;
    }

    /**
     * The form shows one amount. Pledges saved before that have one per method, which the
     * allocator adds up, so their sum is what the donor has been giving.
     *
     * @param \Solidarity\Donor\Entity\PaymentMethod[] $paymentMethods
     * @return array{int, int} amount and currency; dinars when both currencies are involved
     */
    private function total(array $paymentMethods): array
    {
        $rsd = 0;
        $eur = 0;
        foreach ($paymentMethods as $paymentMethod) {
            if ($paymentMethod->type === PaymentMethod::TYPE_BANK_TRANSFER) {
                $rsd += $paymentMethod->amount;
            } else {
                $eur += $paymentMethod->amount;
            }
        }

        return $rsd === 0 && $eur > 0
            ? [$eur, PaymentMethod::CURRENCY_EUR]
            : [$rsd + TransactionEntity::eurToRsd($eur), PaymentMethod::CURRENCY_RSD];
    }
}
