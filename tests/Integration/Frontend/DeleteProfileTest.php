<?php

declare(strict_types=1);

namespace Solidarity\Tests\Integration\Frontend;

use PHPUnit\Framework\Attributes\CoversClass;
use Skeletor\Core\Login\Service\Login;
use Solidarity\Backend\Service\Redaction;
use Solidarity\Donor\Entity\Donor;
use Solidarity\EmailList\Entity\EmailList;
use Solidarity\EmailList\Repository\EmailListRepository;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\Frontend\Action\Donor\DeleteProfile;
use Solidarity\Tests\Stub\SessionCsrfStub;
use Solidarity\Transaction\Entity\Transaction;

/**
 * What Redaction itself erases is covered by RedactionTest; this covers who may trigger it
 * and what the profile page adds.
 */
#[CoversClass(DeleteProfile::class)]
#[CoversClass(EmailListRepository::class)]
final class DeleteProfileTest extends FrontendActionTestCase
{
    public function testTheDonorGoesAndTheirTransactionStaysWithoutAName(): void
    {
        $project = $this->createProject('MSP');
        $period = $this->createPeriod($project);
        $donor = $this->createDonor();
        $transactionId = $this->createTransaction(
            $donor, $this->createBeneficiary(), $project, $period, 5000
        )->getId();
        $donorId = $donor->getId();

        $login = $this->createMock(Login::class);
        $login->expects(self::once())->method('logout');
        $response = $this->action($donor, $login)($this->post(), $this->emptyResponse());

        self::assertTrue($this->decode($response)['success']);
        $this->em()->clear();
        self::assertNull($this->em()->find(Donor::class, $donorId));
        self::assertNull($this->em()->find(Transaction::class, $transactionId)->donor);
    }

    public function testTheNewsletterSignupGoesButAnOptOutIsRemembered(): void
    {
        $donor = $this->createDonor(email: 'me@example.com');
        foreach (['me@example.com', 'other@example.com'] as $email) {
            $signup = new EmailList();
            $signup->email = $email;
            $this->em()->persist($signup);
        }
        $this->em()->flush();
        $optOuts = new EmailOptOutRepository($this->em());
        $optOuts->optOut('me@example.com', 'link');

        $this->action($donor)($this->post(), $this->emptyResponse());

        $this->em()->clear();
        $signups = new EmailListRepository($this->em());
        self::assertNull($signups->findByEmail('me@example.com'));
        self::assertNotNull($signups->findByEmail('other@example.com'));
        self::assertTrue($optOuts->isOptedOut('me@example.com'));
    }

    public function testAPostedIdIsIgnored(): void
    {
        $me = $this->createDonor();
        $victim = $this->createDonor();
        $victimId = $victim->getId();

        $this->action($me)($this->post(['id' => $victimId]), $this->emptyResponse());

        $this->em()->clear();
        self::assertNotNull($this->em()->find(Donor::class, $victimId));
    }

    public function testAGuestAndAForgedTokenDeleteNothing(): void
    {
        $donor = $this->createDonor();
        $donorId = $donor->getId();
        $login = $this->createMock(Login::class);
        $login->expects(self::never())->method('logout');

        $guest = $this->action(null, $login)($this->post(), $this->emptyResponse());
        $forged = $this->action($donor, $login)($this->forgedPost(), $this->emptyResponse());

        self::assertSame(401, $guest->getStatusCode());
        self::assertSame(400, $forged->getStatusCode());
        $this->em()->clear();
        self::assertNotNull($this->em()->find(Donor::class, $donorId));
    }

    private function action(?Donor $donor, ?Login $login = null): DeleteProfile
    {
        return new DeleteProfile(
            $this->logger(), $this->config(), $this->engine(), $this->realDonorService(),
            $this->navigation(), $this->socialLinks(), $this->session($donor),
            new Redaction($this->em()), new EmailListRepository($this->em()),
            $login ?? $this->createStub(Login::class), new SessionCsrfStub(),
        );
    }
}
