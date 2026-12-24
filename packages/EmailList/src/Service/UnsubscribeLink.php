<?php

declare(strict_types=1);

namespace Solidarity\EmailList\Service;

use Skeletor\Core\Config\Config;

/**
 * Builds and reads the unsubscribe link in announcement mails.
 *
 * The token is the address itself, encrypted and authenticated (AES-256-GCM). So there is no
 * row to store per recipient per mailing, nobody can opt out somebody else by editing the
 * link, and the address is not readable in access logs or analytics. It never expires: an
 * unsubscribe link in an old mail has to keep working.
 *
 * Changing unsubscribe.secret breaks the link in every mail already sent.
 */
class UnsubscribeLink
{
    public const PATH = '/odjava-sa-liste';

    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const MIN_SECRET_LENGTH = 32;

    public function __construct(private Config $config)
    {
    }

    public function isConfigured(): bool
    {
        return strlen($this->secret()) >= self::MIN_SECRET_LENGTH;
    }

    public function urlFor(string $email): string
    {
        return $this->config->offsetGet('baseUrl') . self::PATH . '?token=' . $this->tokenFor($email);
    }

    public function tokenFor(string $email): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException(sprintf(
                'unsubscribe.secret is missing or shorter than %d characters in config-local.php.',
                self::MIN_SECRET_LENGTH
            ));
        }

        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $encrypted = openssl_encrypt($email, self::CIPHER, $this->key(), OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);
        if ($encrypted === false) {
            throw new \RuntimeException('Could not build the unsubscribe token.');
        }

        return rtrim(strtr(base64_encode($iv . $tag . $encrypted), '+/', '-_'), '=');
    }

    /** The address the token was issued for, or null when it is not one of ours. */
    public function emailFrom(string $token): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        $raw = base64_decode(strtr($token, '-_', '+/'), true);
        if ($raw === false || strlen($raw) <= self::IV_LENGTH + self::TAG_LENGTH) {
            return null;
        }

        $email = openssl_decrypt(
            substr($raw, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            $this->key(),
            OPENSSL_RAW_DATA,
            substr($raw, 0, self::IV_LENGTH),
            substr($raw, self::IV_LENGTH, self::TAG_LENGTH)
        );

        return $email === false ? null : $email;
    }

    private function secret(): string
    {
        return (string) ($this->config->unsubscribe?->secret ?? '');
    }

    private function key(): string
    {
        return hash('sha256', $this->secret(), true);
    }
}
