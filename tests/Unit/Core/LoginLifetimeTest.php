<?php

declare(strict_types=1);

namespace Solidarity\Tests\Unit\Core;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Solidarity\Core\LoginLifetime;

#[CoversClass(LoginLifetime::class)]
final class LoginLifetimeTest extends TestCase
{
    private const NOW = 1_800_000_000;

    /** @return array<string, array{string, int}> */
    public static function lifetimes(): array
    {
        return [
            'donor: 30 days' => ['donor', 30 * 86400],
            'delegate: 7 days' => ['delegate', 7 * 86400],
            'staff: 24 hours' => ['user', 86400],
            'unknown type: 24 hours' => ['something', 86400],
        ];
    }

    #[DataProvider('lifetimes')]
    public function testALoginLastsExactlyItsLifetime(string $type, int $seconds): void
    {
        $session = ['loggedIn' => 5, 'loggedInEntityType' => $type];

        self::assertFalse(LoginLifetime::hasExpired($session, 'sid', self::NOW));
        self::assertFalse(LoginLifetime::hasExpired($session, 'sid', self::NOW + $seconds - 1));
        self::assertTrue(LoginLifetime::hasExpired($session, 'sid', self::NOW + $seconds));
    }

    public function testLoggingInAgainStartsTheClockOver(): void
    {
        $session = ['loggedIn' => 5, 'loggedInEntityType' => 'user'];
        LoginLifetime::hasExpired($session, 'old-sid', self::NOW);

        // Login regenerates the session id but keeps the rest of the session.
        self::assertFalse(LoginLifetime::hasExpired($session, 'new-sid', self::NOW + 2 * 86400));
        self::assertFalse(LoginLifetime::hasExpired($session, 'new-sid', self::NOW + 3 * 86400 - 1));
    }

    public function testAVisitorWhoIsNotLoggedInIsLeftAlone(): void
    {
        $session = ['preferredLocale' => 'en'];

        self::assertFalse(LoginLifetime::hasExpired($session, 'sid', self::NOW));
        self::assertSame(['preferredLocale' => 'en'], $session);
    }

    public function testTheCookieOutlivesTheLongestLoginOfItsApp(): void
    {
        self::assertSame(30 * 86400, LoginLifetime::forCookie(backend: false));
        self::assertSame(7 * 86400, LoginLifetime::forCookie(backend: true));
    }
}
