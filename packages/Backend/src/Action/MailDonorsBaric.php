<?php

namespace Solidarity\Backend\Action;

/**
 * The Barič appeal (themes/email/donorBaric.php, card layout) to every donor. Same recipients,
 * modes and no-resume caveat as MailDonors:
 *
 *   php public/cli.php mailDonorsBaric dry
 *   php public/cli.php mailDonorsBaric test=you@example.com
 *   php public/cli.php mailDonorsBaric run
 */
class MailDonorsBaric extends MailDonors
{
    protected const COMMAND = 'mailDonorsBaric';

    protected function sendOne(string $email, string $displayName, ?object $recipient = null): void
    {
        $this->mailer->sendDonorBaricMail($email, $displayName);
    }
}
