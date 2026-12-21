<?php
namespace Solidarity\Core;

/**
 * How long a login lasts, counted from the moment of logging in: 30 days for donors, 7 days
 * for delegates, 24 hours for staff.
 *
 * The cookie alone cannot carry this. Delegates and staff share the backend's cookie, and its
 * lifetime is fixed before anyone knows which of the two is logging in, so the limit is
 * enforced on the server, from a stamp kept in the session.
 *
 * Wired up in config/bootstrap.php, where the session is started.
 */
final class LoginLifetime
{
    private const DAY = 86400;

    private const BY_ENTITY_TYPE = [
        'donor' => 30 * self::DAY,
        'delegate' => 7 * self::DAY,
        'user' => self::DAY,
    ];

    /** Visitors who are not logged in, and any account type not listed above. */
    private const DEFAULT = self::DAY;

    private const STAMP = 'loginStamp';

    public static function forEntityType(?string $entityType): int
    {
        return self::BY_ENTITY_TYPE[$entityType ?? ''] ?? self::DEFAULT;
    }

    /** The cookie has to outlive the longest login its app can hold. */
    public static function forCookie(bool $backend): int
    {
        return self::forEntityType($backend ? 'delegate' : 'donor');
    }

    /**
     * Whether the login in this session has run out. Stamps the session the first time it
     * sees a login.
     *
     * The stamp is tied to the session id because logging in always regenerates the id
     * (Skeletor's Login::login()), which is what tells a fresh login from a continuing one.
     *
     * @param array<string, mixed> $session $_SESSION
     */
    public static function hasExpired(array &$session, string $sessionId, int $now): bool
    {
        if (empty($session['loggedIn'])) {
            return false;
        }

        $stamp = $session[self::STAMP] ?? null;
        if (!is_array($stamp) || ($stamp['id'] ?? null) !== $sessionId) {
            $session[self::STAMP] = ['id' => $sessionId, 'at' => $now];

            return false;
        }

        return $now - $stamp['at'] >= self::forEntityType($session['loggedInEntityType'] ?? null);
    }
}
