<?php

namespace Solidarity\Backend\Action;

use Doctrine\ORM\EntityManagerInterface;
use League\Plates\Engine;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Action\Web\Html;
use Skeletor\Core\Config\Config;
use Solidarity\Donor\Entity\Donor;
use Solidarity\Donor\Service\InstructionsLoginLink;
use Solidarity\Mailer\Service\Mailer;
use Solidarity\Transaction\Entity\Transaction;

/**
 * Re-send the "new instructions" mail for an allocation round whose mails did not go out
 * (e.g. createTransactions run by hand without APPLICATION_ENV=production, so every send
 * went to a Mailpit that is not there).
 *
 * Recipients: every donor owning at least one transaction with id in [from, to] (both
 * inclusive) that is still waiting for payment (status NEW) - one already paid, cancelled
 * or expired needs no reminder. One mail per donor, however many instructions they got:
 * the mail names no transaction, it points at the page. The same mail and login link as
 * CreateTransaction sends.
 *
 * Both ends are required, so this can never fall back to "every unpaid instruction ever".
 *
 *   php public/cli.php resendInstructionsMail dry from=12001 to=12127
 *   php public/cli.php resendInstructionsMail test=you@example.com
 *   APPLICATION_ENV=production php public/cli.php resendInstructionsMail run from=12001 to=12127
 *
 * There is no resume: running `run` twice mails everybody twice.
 */
class ResendInstructionsMail extends Html
{
    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        private EntityManagerInterface $em,
        private Mailer $mailer,
        private InstructionsLoginLink $instructionsLoginLink,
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
        $from = null;
        $to = null;
        foreach ($params as $param) {
            if (!is_string($param)) {
                continue;
            }
            if (str_starts_with($param, 'test=')) {
                $testAddress = trim(substr($param, 5));
            }
            if (preg_match('/^from=(\d+)$/', $param, $m)) {
                $from = (int) $m[1];
            }
            if (preg_match('/^to=(\d+)$/', $param, $m)) {
                $to = (int) $m[1];
            }
        }

        if ($testAddress !== null) {
            if (!filter_var($testAddress, FILTER_VALIDATE_EMAIL)) {
                echo sprintf('"%s" is not an email address.', $testAddress) . PHP_EOL;
                return $response;
            }
            // No login link: it would be issued for a real donor account, not this address.
            $this->mailer->sendDonorInstructionsMail($testAddress, 'Test Donator', null);
            echo sprintf('Test copy sent to %s (without the login button).', $testAddress) . PHP_EOL;
            return $response;
        }

        if ((!$dry && !$run) || $from === null || $to === null) {
            echo 'Usage: php public/cli.php resendInstructionsMail dry|run from=<first transaction id> to=<last transaction id> | test=<email>' . PHP_EOL;
            return $response;
        }
        if ($from > $to) {
            echo sprintf('from (%d) is greater than to (%d).', $from, $to) . PHP_EOL;
            return $response;
        }

        $rows = $this->em->createQueryBuilder()
            ->select('d.id AS donorId', 'COUNT(t.id) AS instructions', 'SUM(t.amount) AS amount')
            ->from(Transaction::class, 't')
            ->join('t.donor', 'd')
            ->where('t.status = :status')
            ->andWhere('t.id BETWEEN :from AND :to')
            ->setParameter('status', Transaction::STATUS_NEW)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('d.id')
            ->orderBy('d.id')
            ->getQuery()
            ->getArrayResult();

        echo sprintf(
            '=== RESEND INSTRUCTIONS MAIL %s — %s === transactions %d-%d, %d donor(s), %s unpaid instruction(s), %s RSD, mail via %s',
            $dry ? 'DRY-RUN' : 'RUN',
            date('Y-m-d H:i:s'),
            $from,
            $to,
            count($rows),
            array_sum(array_column($rows, 'instructions')),
            number_format((float) array_sum(array_column($rows, 'amount')), 0, ',', '.'),
            \Solidarity\Core\Environment::isProduction() ? 'MailerSend' : 'Mailpit (APPLICATION_ENV is not production!)'
        ) . PHP_EOL;

        $sent = 0;
        $failed = 0;
        foreach ($rows as $row) {
            $donor = $this->em->find(Donor::class, $row['donorId']);
            if ($dry) {
                echo sprintf("  %-8d %-40s %d instr. %s RSD\n", $donor->id, $donor->email, $row['instructions'], $row['amount']);
                continue;
            }
            try {
                // As in CreateTransaction: a link that cannot be issued costs the button,
                // not the notification.
                $loginUrl = null;
                try {
                    $loginUrl = $this->instructionsLoginLink->issue($donor);
                } catch (\Throwable $linkError) {
                    $this->getLogger()->error(sprintf(
                        'Login link failed for donor %d (%s), mailing without CTA: %s',
                        $donor->id, $donor->email, $linkError->getMessage()
                    ));
                }
                $this->mailer->sendDonorInstructionsMail($donor->email, $donor->getDisplayName(), $loginUrl);
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                $this->getLogger()->error(sprintf(
                    'Resent instructions mail failed for donor %d (%s): %s', $donor->id, $donor->email, $e->getMessage()
                ));
                echo sprintf("  FAILED  %-8d %s — %s\n", $donor->id, $donor->email, $e->getMessage());
            }
        }

        if ($dry) {
            echo sprintf('%d would be mailed. Nothing was sent.', count($rows)) . PHP_EOL;
            return $response;
        }

        $summary = sprintf('%d sent, %d failed.', $sent, $failed);
        echo $summary . PHP_EOL;
        if ($failed) {
            $this->getLogger()->error('resendInstructionsMail: ' . $summary . ' See the log for addresses.');
        }

        return $response;
    }
}
