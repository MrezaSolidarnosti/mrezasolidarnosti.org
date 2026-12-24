<?php

namespace Solidarity\Backend\Blocks\BlockViewFilters;

use Skeletor\ContentEditor\Contracts\BlockViewFilterInterface;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\Frontend\Service\Session;
use Solidarity\Transaction\Service\Transaction;

class Profiledata implements BlockViewFilterInterface
{
    public function __construct(
        protected Session $session,
        protected Transaction $transactionService,
        protected \Solidarity\Donor\Service\Donor $donorService,
        protected EmailOptOutRepository $optOuts
    )
    {

    }

    public function filter(array $data): array
    {
        $data['isDonorLoggedIn'] = $this->session->isDonor();
        $data['donor'] = $data['isDonorLoggedIn'] ? $this->session->getUser() : null;
        if (!$data['donor']) {
            // A guest, or a session on another device that outlived a deleted profile. The
            // template renders nothing without a donor.
            return $data;
        }
        $data['canMarkAffectedByBarich'] = $this->donorService->canMarkAffectedByBarich($data['donor']->getId());
        $data['newsletterSubscribed'] = !$this->optOuts->isOptedOut($data['donor']->email);
        $data['totalDonated'] = number_format($this->transactionService->getPaidSumAmountForDonor($data['donor']));
        $data['totalDonatedEUR'] = \Solidarity\Transaction\Entity\Transaction::rsdToEur(
            $this->transactionService->getPaidSumAmountForDonor($data['donor'])
        );
        $data['totalTransactions'] = $this->transactionService->getTransactionCountForDonor($data['donor']);

        return $data;
    }
}
