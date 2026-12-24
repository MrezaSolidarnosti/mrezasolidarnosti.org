<?php

declare(strict_types=1);

namespace Solidarity\Tests\Integration\Frontend;

use GuzzleHttp\Psr7\ServerRequest;
use League\Plates\Engine;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Message\ServerRequestInterface;
use Skeletor\Core\Config\Config;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\EmailList\Service\UnsubscribeLink;
use Solidarity\Frontend\Action\Unsubscribe;

#[CoversClass(Unsubscribe::class)]
#[CoversClass(EmailOptOutRepository::class)]
final class UnsubscribeTest extends FrontendActionTestCase
{
    /** @var array<string, mixed> data the page was rendered with */
    private array $page = [];

    public function testOpeningTheLinkOnlyAsks(): void
    {
        // Mail clients prefetch links, so a GET must never opt anybody out.
        $this->visit($this->request('GET', $this->token()));

        self::assertSame('confirm', $this->page['state']);
        self::assertFalse($this->optOuts()->isOptedOut('donor@example.com'));
    }

    public function testConfirmingOptsTheAddressOut(): void
    {
        $this->visit($this->request('POST')->withParsedBody(['token' => $this->token()]));

        self::assertSame('done', $this->page['state']);
        self::assertSame('link', $this->source('donor@example.com'));
    }

    public function testTheMailProgramsOneClickPostWorksWithNoCsrfToken(): void
    {
        $this->visit($this->request('POST', $this->token())->withParsedBody(['List-Unsubscribe' => 'One-Click']));

        self::assertSame('one-click', $this->source('donor@example.com'));
    }

    public function testOptingOutTwiceIsHarmlessAndKeepsTheFirstRecord(): void
    {
        $this->optOuts()->optOut('donor@example.com', 'manual');
        $this->visit($this->request('POST')->withParsedBody(['token' => $this->token()]));

        self::assertSame('done', $this->page['state']);
        self::assertSame('manual', $this->source('donor@example.com'));
    }

    public function testAForgedTokenChangesNothing(): void
    {
        $response = $this->visit($this->request('POST')->withParsedBody(['token' => 'donor@example.com']));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('invalid', $this->page['state']);
        self::assertSame(0, (int) $this->em()->getConnection()->fetchOne('SELECT COUNT(*) FROM `email_opt_out`'));
    }

    public function testBulkRecipientsLoseOptedOutAddressesWhateverTheirCase(): void
    {
        $this->optOuts()->optOut(' Donor@Example.com ', 'manual');
        $kept = (object) ['email' => 'other@example.com'];

        self::assertSame(
            [$kept],
            $this->optOuts()->withoutOptedOut([(object) ['email' => 'donor@EXAMPLE.com'], $kept])
        );
    }

    private function visit(ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
    {
        $engine = $this->createStub(Engine::class);
        $engine->method('exists')->willReturn(true);
        $engine->method('render')->willReturnCallback(function (string $name, array $data): string {
            $this->page = $data['data'];

            return '';
        });
        $action = new Unsubscribe(
            $this->logger(), $this->config(), $engine, $this->navigation(), $this->socialLinks(),
            $this->session(), $this->link(), $this->optOuts(),
        );

        return $action($request, $this->emptyResponse());
    }

    private function request(string $method, ?string $token = null): ServerRequestInterface
    {
        return (new ServerRequest($method, UnsubscribeLink::PATH))
            ->withQueryParams($token === null ? [] : ['token' => $token]);
    }

    private function token(): string
    {
        return $this->link()->tokenFor('Donor@example.com');
    }

    private function link(): UnsubscribeLink
    {
        return new UnsubscribeLink(new Config([
            'baseUrl' => self::BASE_URL,
            'unsubscribe' => ['secret' => str_repeat('a', 32)],
        ]));
    }

    private function optOuts(): EmailOptOutRepository
    {
        return new EmailOptOutRepository($this->em());
    }

    private function source(string $email): mixed
    {
        return $this->em()->getConnection()->fetchOne(
            'SELECT source FROM `email_opt_out` WHERE email = :email',
            ['email' => $email]
        );
    }
}
