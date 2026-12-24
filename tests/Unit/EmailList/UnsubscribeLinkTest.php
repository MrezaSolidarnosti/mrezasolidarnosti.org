<?php

declare(strict_types=1);

namespace Solidarity\Tests\Unit\EmailList;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Skeletor\Core\Config\Config;
use Solidarity\EmailList\Service\UnsubscribeLink;

#[CoversClass(UnsubscribeLink::class)]
final class UnsubscribeLinkTest extends TestCase
{
    public function testTheLinkLeadsBackToTheAddressWithoutShowingIt(): void
    {
        $link = $this->link();

        $url = $link->urlFor('Donor+test@example.com');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        self::assertStringStartsWith('https://solidarity.local/odjava-sa-liste?token=', $url);
        self::assertStringNotContainsString('example', $url);
        self::assertSame('Donor+test@example.com', $link->emailFrom($query['token']));
    }

    public function testAnAlteredTokenIsRefused(): void
    {
        $link = $this->link();
        $token = $link->tokenFor('donor@example.com');
        $token[30] = $token[30] === 'A' ? 'B' : 'A';

        self::assertNull($link->emailFrom($token));
    }

    public function testATokenMadeWithAnotherSecretIsRefused(): void
    {
        self::assertNull($this->link()->emailFrom($this->link(str_repeat('b', 32))->tokenFor('donor@example.com')));
    }

    public function testGarbageIsRefused(): void
    {
        foreach (['', 'x', '!!!', 'donor@example.com', str_repeat('A', 200)] as $token) {
            self::assertNull($this->link()->emailFrom($token), $token);
        }
    }

    public function testNothingIsIssuedOrAcceptedWithoutAProperSecret(): void
    {
        $token = $this->link()->tokenFor('donor@example.com');
        $link = $this->link('too-short');

        self::assertFalse($link->isConfigured());
        self::assertNull($link->emailFrom($token));
        $this->expectException(\RuntimeException::class);
        $link->tokenFor('donor@example.com');
    }

    private function link(?string $secret = null): UnsubscribeLink
    {
        return new UnsubscribeLink(new Config([
            'baseUrl' => 'https://solidarity.local',
            'unsubscribe' => ['secret' => $secret ?? str_repeat('a', 32)],
        ]));
    }
}
