<?php

namespace Solidarity\Backend\Action;

use League\Plates\Engine;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Config\Config;
use Solidarity\Delegate\Entity\Delegate;
use Solidarity\Delegate\Repository\DelegateRepository;
use Solidarity\Donor\Repository\DonorRepository;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\EmailList\Service\UnsubscribeLink;
use Solidarity\Mailer\Service\Mailer;

/**
 * The "help Barič" donation appeal (themes/email/donorBaricDonate.php, card layout) to every
 * donor AND every delegate. Same modes and no-resume caveat as MailDonors:
 *
 *   php public/cli.php mailDonorsBaricDonate dry
 *   php public/cli.php mailDonorsBaricDonate test=you@example.com
 *   APPLICATION_ENV=production php public/cli.php mailDonorsBaricDonate run
 */
class MailDonorsBaricDonate extends MailDonors
{
    protected const COMMAND = 'mailDonorsBaricDonate';

    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        DonorRepository $donors,
        Mailer $mailer,
        EmailOptOutRepository $optOuts,
        UnsubscribeLink $unsubscribeLink,
        private DelegateRepository $delegates,
    ) {
        parent::__construct($logger, $config, $template, $donors, $mailer, $optOuts, $unsubscribeLink);
    }

    /**
     * One mail per address. Donors come first, so somebody who is both is mailed as a donor
     * and gets the login link, which works for them.
     */
    protected function recipients(): array
    {
        $unique = [];
        foreach ([...parent::recipients(), ...$this->delegates->getBroadcastRecipients()] as $recipient) {
            $unique[mb_strtolower(trim($recipient->email))] ??= $recipient;
        }

        return array_values($unique);
    }

    protected function sendOne(string $email, string $displayName, ?object $recipient = null): void
    {
        $this->mailer->sendDonorBaricDonateMail($email, $displayName, !$recipient instanceof Delegate);
    }
}
