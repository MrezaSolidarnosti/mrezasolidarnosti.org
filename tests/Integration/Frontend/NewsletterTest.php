<?php

declare(strict_types=1);

namespace Solidarity\Tests\Integration\Frontend;

use PHPUnit\Framework\Attributes\CoversClass;
use Solidarity\Donor\Entity\Donor;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\Frontend\Action\Donor\Newsletter;
use Solidarity\Tests\Stub\SessionCsrfStub;

#[CoversClass(Newsletter::class)]
#[CoversClass(EmailOptOutRepository::class)]
final class NewsletterTest extends FrontendActionTestCase
{
    public function testUntickingOptsTheDonorOut(): void
    {
        $donor = $this->createDonor(email: 'Me@example.com');

        $response = $this->action($donor)($this->post(['subscribed' => '0']), $this->emptyResponse());

        self::assertTrue($this->decode($response)['success']);
        self::assertTrue($this->optOuts()->isOptedOut('me@example.com'));
    }

    public function testTickingBringsBackADonorWhoUsedTheLinkInAMail(): void
    {
        $donor = $this->createDonor(email: 'Me@example.com');
        $this->optOuts()->optOut('me@example.com', 'link');

        $response = $this->action($donor)($this->post(['subscribed' => '1']), $this->emptyResponse());

        self::assertTrue($this->decode($response)['success']);
        self::assertFalse($this->optOuts()->isOptedOut('me@example.com'));
    }

    public function testAPostedAddressIsIgnored(): void
    {
        $donor = $this->createDonor(email: 'me@example.com');

        $this->action($donor)(
            $this->post(['subscribed' => '0', 'email' => 'victim@example.com']),
            $this->emptyResponse(),
        );

        self::assertFalse($this->optOuts()->isOptedOut('victim@example.com'));
    }

    public function testAGuestAndAForgedTokenChangeNothing(): void
    {
        $donor = $this->createDonor(email: 'me@example.com');

        $guest = $this->action(null)($this->post(['subscribed' => '0']), $this->emptyResponse());
        $forged = $this->action($donor)($this->forgedPost(['subscribed' => '0']), $this->emptyResponse());

        self::assertSame(401, $guest->getStatusCode());
        self::assertSame(400, $forged->getStatusCode());
        self::assertFalse($this->optOuts()->isOptedOut('me@example.com'));
    }

    private function optOuts(): EmailOptOutRepository
    {
        return new EmailOptOutRepository($this->em());
    }

    private function action(?Donor $donor): Newsletter
    {
        return new Newsletter(
            $this->logger(), $this->config(), $this->engine(), $this->navigation(), $this->socialLinks(),
            $this->session($donor), $this->optOuts(), new SessionCsrfStub(),
        );
    }
}
