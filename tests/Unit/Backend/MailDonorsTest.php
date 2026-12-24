<?php

declare(strict_types=1);

namespace Solidarity\Tests\Unit\Backend;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use League\Plates\Engine;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Skeletor\Core\Config\Config;
use Solidarity\Backend\Action\MailDonors;
use Solidarity\Donor\Entity\Donor;
use Solidarity\Donor\Repository\DonorRepository;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\EmailList\Service\UnsubscribeLink;
use Solidarity\Mailer\Service\Mailer;

#[CoversClass(MailDonors::class)]
final class MailDonorsTest extends TestCase
{
    /** @var list<string> */
    private array $mailed = [];

    public function testOptedOutDonorsAreSkippedAndCounted(): void
    {
        $this->expectOutputRegex('/1 recipient\(s\), 1 skipped/');

        $this->command(str_repeat('a', 32), 'run');

        self::assertSame(['stays@example.com'], $this->mailed);
    }

    public function testNothingIsSentWithoutTheUnsubscribeSecret(): void
    {
        $this->expectOutputRegex('/Nothing sent/');

        $this->command('', 'run');
        $this->command('', 'test=me@example.com');

        self::assertSame([], $this->mailed);
    }

    private function command(string $secret, string $mode): void
    {
        $stays = $this->donor(1, 'stays@example.com');
        $donors = $this->createStub(DonorRepository::class);
        $donors->method('getBroadcastRecipients')->willReturn([$this->donor(2, 'left@example.com'), $stays]);
        $optOuts = $this->createStub(EmailOptOutRepository::class);
        $optOuts->method('withoutOptedOut')->willReturn([$stays]);
        $mailer = $this->createStub(Mailer::class);
        $mailer->method('sendDonorBroadcastMail')->willReturnCallback(function (string $email): void {
            $this->mailed[] = $email;
        });

        $config = new Config(['unsubscribe' => ['secret' => $secret]]);
        $action = new MailDonors(
            new NullLogger(), $config, $this->createStub(Engine::class), $donors, $mailer, $optOuts, new UnsubscribeLink($config),
        );
        $action((new ServerRequest('GET', '/'))->withAttribute('params', [$mode]), new Response());
    }

    private function donor(int $id, string $email): Donor
    {
        $donor = new Donor();
        $donor->id = $id;
        $donor->email = $email;
        $donor->firstName = 'Petar';
        $donor->lastName = 'Petrović';

        return $donor;
    }
}
