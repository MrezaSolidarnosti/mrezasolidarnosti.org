<?php
namespace Solidarity\Mailer\Service;

use Skeletor\Core\Config\Config;
use Skeletor\Core\Mailer\Exception\MailNotSentException;
use League\Plates\Engine;
use MailerSend\Helpers\Builder\Attachment;
use MailerSend\Helpers\Builder\EmailParams;
use MailerSend\Helpers\Builder\Recipient;
use MailerSend\MailerSend;
use Monolog\LogRecord;
use Psr\Log\LoggerInterface as Logger;
use Solidarity\EmailList\Service\UnsubscribeLink;

class Mailer extends \Skeletor\Core\Mailer\Service\MailerSendMailer
{
    /** @var \Closure(): \PHPMailer\PHPMailer\PHPMailer|null */
    private ?\Closure $smtpFactory;

    /**
     * $smtpFactory is the seam that makes the environment guard below testable: without
     * it catchViaSmtp() news up a PHPMailer and opens a socket, so a test of "does this go
     * to the donor or to Mailpit" would have to actually send mail. It is typed `callable`
     * rather than `Closure` on purpose — PHP-DI would try to resolve a class type-hint out
     * of the container, and this service is autowired.
     */
    public function __construct(MailerSend $mail, Config $config, Engine $template, ?callable $smtpFactory = null)
    {
        parent::__construct($mail, $config, $template);
        $this->smtpFactory = $smtpFactory !== null ? \Closure::fromCallable($smtpFactory) : null;
    }

    /**
     * Only production sends through MailerSend. Everywhere else (development,
     * staging, CLI/cron without APPLICATION_ENV set) the mail is caught via SMTP
     * — Mailpit in dev — so no real email is ever sent outside production.
     */
    protected function send($recipients, $subject, $html)
    {
        if (\Solidarity\Core\Environment::isProduction()) {
            parent::send($recipients, $subject, $html);
            return;
        }

        $this->catchViaSmtp($recipients, $subject, $html);
    }

    /**
     * Send one announcement: anything the person did not ask for. $data must carry the
     * unsubscribeUrl from bulkData(), which puts the link in the footer; this adds the headers
     * behind the mail program's own unsubscribe button when unsubscribe.oneClickHeader is on.
     */
    private function sendBulk(string $email, string $displayName, string $subject, string $template, array $data): void
    {
        $recipients = [new Recipient($email, $displayName !== '' ? $displayName : $email)];
        $html = $this->render($template, $data);

        if (!($this->config->unsubscribe?->oneClickHeader ?? false)) {
            $this->send($recipients, $subject, $html);
            return;
        }

        $headers = [
            'List-Unsubscribe' => '<' . $data['unsubscribeUrl'] . '>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ];
        if (\Solidarity\Core\Environment::isProduction()) {
            $this->sendWithHeaders($recipients, $subject, $html, $headers);
            return;
        }

        $this->catchViaSmtp($recipients, $subject, $html, $headers);
    }

    /** @return array<string, mixed> what every announcement template and its footer need */
    private function bulkData(string $email, string $displayName): array
    {
        return [
            'displayName' => $displayName,
            'baseUrl' => $this->config->offsetGet('baseUrl'),
            'unsubscribeUrl' => (new UnsubscribeLink($this->config))->urlFor($email),
        ];
    }

    /**
     * MailerSendMailer::send() with custom headers, which the framework's does not take.
     *
     * @param Recipient[] $recipients
     * @param array<string, string> $headers
     */
    private function sendWithHeaders(array $recipients, string $subject, string $html, array $headers): void
    {
        $params = (new EmailParams())
            ->setFrom($this->config->mailer->from)
            ->setFromName($this->config->appName)
            ->setRecipients($recipients)
            ->setSubject($subject)
            ->setHtml($html)
            ->setReplyTo($this->config->mailer->from)
            ->setReplyToName($this->config->appName)
            // Plain arrays: the SDK passes headers to the API as they are, unlike recipients.
            ->setHeaders(array_map(
                static fn (string $name, string $value): array => ['name' => $name, 'value' => $value],
                array_keys($headers),
                $headers
            ));

        try {
            $response = $this->mail->email->send($params);
        } catch (\Exception $e) {
            throw new MailNotSentException(sprintf('MailerSend request failed: %s', $e->getMessage()), 0, $e);
        }
        if ($response['status_code'] !== 202) {
            throw new MailNotSentException(
                sprintf('MailerSend rejected the message with status %d', $response['status_code'])
            );
        }
    }

    /**
     * @param \MailerSend\Helpers\Builder\Recipient[] $recipients
     * @param array<string, string> $headers
     */
    private function catchViaSmtp($recipients, string $subject, string $html, array $headers = []): void
    {
        $smtp = $this->config->mailer->smtp;

        $mail = $this->smtpFactory !== null
            ? ($this->smtpFactory)()
            : new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtp->host;
        $mail->Port = (int) $smtp->port;
        $mail->SMTPAuth = false;
        $mail->CharSet = \PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
        $mail->setFrom($this->config->mailer->from, $this->config->offsetGet('appName'));
        foreach ($recipients as $recipient) {
            $data = $recipient->toArray();
            $mail->addAddress($data['email'], (string) ($data['name'] ?? ''));
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags($html);
        foreach ($headers as $name => $value) {
            $mail->addCustomHeader($name, $value);
        }
        $mail->send();
    }

    public function sendDonorInstructionsMail($email, $displayName, ?string $loginUrl = null)
    {
        // These keys are the template's contract: donorInstructions.php reads
        // $data['displayName'] and $data['loginUrl']. This passed 'name' and no URL at all,
        // so every one of these mails went out with an unaddressed greeting and a button
        // whose href was the empty string.
        $body = $this->render('donorInstructions', [
            'displayName' => $displayName,
            'loginUrl' => $loginUrl,
            'baseUrl' => $this->config->offsetGet('baseUrl')
        ]);
        $recipients = [
            new Recipient($email, $displayName),
        ];
        $subject = 'Stigle su ti nove instrukcije za uplatu';

        $this->send($recipients, $subject, $body);
    }


    public function sendDonorRegisteredMail($email, $name, $token)
    {
        $body = $this->render('donorRegistered', [
            'name' => $name,
            'token' => $token,
            'baseUrl' => $this->config->offsetGet('baseUrl')
        ]);
        $recipients = [
            new Recipient($email, $email),
        ];
        $subject = 'Potvrda registracije donatora na Mrežu solidarnosti';

        $this->send($recipients, $subject, $body);
    }

    public function sendDonorLoginMail(string $email, string $displayName, string $token, bool $markBaric = false, bool $toDonate = false): void
    {
        $baseUrl = $this->config->offsetGet('baseUrl');
        // The Barič and donate intents travel in the link, not the session: the mail is often
        // opened on another device or browser than the one that asked for it.
        $magicLinkUrl = $baseUrl . '/donor/verifyEmail?token=' . $token . ($markBaric ? '&baric=1' : '')
            . ($toDonate ? '&donate=1' : '');

        $body = $this->render('magicLink', [
            'displayName' => $displayName,
            'loginUrl' => $magicLinkUrl, // template reads $data['loginUrl']
            'baseUrl' => $baseUrl,
        ]);

        $this->send([new Recipient($email, $email)], 'Vaš link za prijavu na Mrežu solidarnosti', $body);
    }

    /**
     * The one-off announcement `mailDonors` sends to the whole donor base.
     */
    public function sendDonorBroadcastMail(string $email, string $displayName): void
    {
        $subject = 'Od sada solidarnost prelazi granice';

        $this->sendBulk($email, $displayName, $subject, 'donorBroadcast', $this->bulkData($email, $displayName));
    }

    public function sendDonorBaricMail(string $email, string $displayName): void
    {
        $subject = 'Solidarnost za Barič';

        $this->sendBulk($email, $displayName, $subject, 'donorBaric', $this->bulkData($email, $displayName));
    }

    /**
     * The "help Barič" donation appeal `mailDonorsBaricDonate` sends to donors and delegates.
     *
     * $isDonor picks the donate link: a donor logs in and lands on the donate page, while a
     * delegate with no donor account goes to registration - the login form would tell them to
     * check their inbox and never send anything.
     */
    public function sendDonorBaricDonateMail(string $email, string $displayName, bool $isDonor = true): void
    {
        $subject = 'Barič: pomozimo ljudima iz naše zajednice';

        $this->sendBulk($email, $displayName, $subject, 'donorBaricDonate', $this->bulkData($email, $displayName) + [
            'donateUrl' => $this->config->offsetGet('baseUrl')
                . ($isDonor ? '/logovanje?donate=1' : '/registracija-donatora'),
        ]);
    }

}