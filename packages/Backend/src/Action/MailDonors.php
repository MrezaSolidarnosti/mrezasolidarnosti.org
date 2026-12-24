<?php

namespace Solidarity\Backend\Action;

use Skeletor\Core\Config\Config;
use League\Plates\Engine;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Action\Web\Html;
use Solidarity\Delegate\Entity\Delegate;
use Solidarity\Donor\Entity\Donor;
use Solidarity\Donor\Repository\DonorRepository;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\EmailList\Service\UnsubscribeLink;
use Solidarity\Mailer\Service\Mailer;

/**
 * Send one announcement (themes/email/donorBroadcast.php) to every donor.
 *
 * Who receives it is DonorRepository::getBroadcastRecipients() — everyone except DELETED and
 * PROBLEM accounts. That is deliberately wider than the allocation pool: a donor we have
 * stopped issuing instructions to is still someone we talk to. Addresses that opted out
 * (email_opt_out) are taken off afterwards, for every subclass too; a test= copy ignores
 * that list. Without unsubscribe.secret nothing is sent, because the link could not be built.
 *
 * One address at a time, and a failure is counted, not thrown: a bounce or a MailerSend
 * hiccup on donor 300 must not stop donors 301+ from getting the mail, and the summary at the
 * end says how many it missed so somebody can look at the log. There is no resume — if the
 * run dies halfway, re-running sends to everybody again — so read the dry-run count first and
 * do not run this twice by accident.
 *
 *   php public/cli.php mailDonors dry                  list who would get it, send nothing
 *   php public/cli.php mailDonors test=you@example.com render and send ONE copy to that
 *                                                      address only — proofread it here
 *   php public/cli.php mailDonors run                  send to everyone
 *
 * Outside production Mailer::send() diverts to Mailpit regardless of the mode, so `run` on a
 * dev box is safe; it is only real on the server.
 */
class MailDonors extends Html
{
    /** The cli map key, for the usage line. */
    protected const COMMAND = 'mailDonors';

    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        protected DonorRepository $donors,
        protected Mailer $mailer,
        private EmailOptOutRepository $optOuts,
        private UnsubscribeLink $unsubscribeLink,
    ) {
        parent::__construct($logger, $config, $template);
    }

    public function __invoke(
        \Psr\Http\Message\ServerRequestInterface $request,
        \Psr\Http\Message\ResponseInterface $response
    ) {
        // CliSkeletor passes the argv tail as the "params" attribute.
        $params = (array) $request->getAttribute('params', []);
        $dry = in_array('dry', $params, true);
        $run = in_array('run', $params, true);
        $testAddress = null;
        foreach ($params as $param) {
            if (is_string($param) && str_starts_with($param, 'test=')) {
                $testAddress = trim(substr($param, 5));
            }
        }

        // Checked up front: otherwise every single recipient would fail one by one.
        if (($run || $testAddress !== null) && !$this->unsubscribeLink->isConfigured()) {
            echo 'Nothing sent: set unsubscribe.secret (32+ characters) in config-local.php first.' . PHP_EOL;
            return $response;
        }

        if ($testAddress !== null) {
            if (!filter_var($testAddress, FILTER_VALIDATE_EMAIL)) {
                echo sprintf('"%s" is not an email address.', $testAddress) . PHP_EOL;
                return $response;
            }
            $this->sendOne($testAddress, 'Test Donator');
            echo sprintf('Test copy sent to %s.', $testAddress) . PHP_EOL;
            return $response;
        }

        // Explicit `run`, nothing else, sends. `mailDonors` with a typo in the mode must
        // not go out to the whole base.
        if (!$dry && !$run) {
            echo sprintf('Usage: php public/cli.php %s dry|run|test=<email>', static::COMMAND) . PHP_EOL;
            return $response;
        }

        $everyone = $this->recipients();
        $recipients = $this->optOuts->withoutOptedOut($everyone);
        echo sprintf(
            '=== MAIL DONORS %s — %s === %d recipient(s), %d skipped (unsubscribed)',
            $dry ? 'DRY-RUN' : 'RUN', date('Y-m-d H:i:s'), count($recipients), count($everyone) - count($recipients)
        ) . PHP_EOL;

        $sent = 0;
        $failed = 0;
        foreach ($recipients as $recipient) {
            $type = $recipient instanceof Delegate ? 'delegate' : 'donor';
            if ($dry) {
                echo sprintf("  %-8s %-8d %s\n", $type, $recipient->getId(), $recipient->email);
                continue;
            }
            try {
                $this->sendOne($recipient->email, (string) $recipient->getDisplayName(), $recipient);
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                $this->getLogger()->error(sprintf(
                    'Broadcast mail failed for %s %d (%s): %s', $type, $recipient->getId(), $recipient->email, $e->getMessage()
                ));
                echo sprintf("  FAILED  %-8s %-8d %s — %s\n", $type, $recipient->getId(), $recipient->email, $e->getMessage());
            }
        }

        if ($dry) {
            echo sprintf('%d would be sent. Nothing was.', count($recipients)) . PHP_EOL;
            return $response;
        }

        $summary = sprintf('%d sent, %d failed.', $sent, $failed);
        echo $summary . PHP_EOL;
        if ($failed) {
            $this->getLogger()->error(static::COMMAND . ': ' . $summary . ' See the log for addresses.');
        }

        return $response;
    }

    /**
     * Who gets the mail, before opt-outs are removed. Subclasses may widen it.
     *
     * @return list<Donor|Delegate>
     */
    protected function recipients(): array
    {
        return $this->donors->getBroadcastRecipients();
    }

    /**
     * The one mail this command sends. Subclasses send a different announcement here.
     * $recipient is null for a test= copy.
     */
    protected function sendOne(string $email, string $displayName, ?object $recipient = null): void
    {
        $this->mailer->sendDonorBroadcastMail($email, $displayName);
    }
}
