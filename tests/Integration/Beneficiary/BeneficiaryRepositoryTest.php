<?php

declare(strict_types=1);

namespace Solidarity\Tests\Integration\Beneficiary;

use PHPUnit\Framework\Attributes\CoversClass;
use Solidarity\Beneficiary\Entity\Beneficiary;
use Solidarity\Beneficiary\Repository\BeneficiaryRepository;
use Solidarity\Tests\Integration\IntegrationTestCase;
use Solidarity\Transaction\Entity\Transaction;

#[CoversClass(BeneficiaryRepository::class)]
final class BeneficiaryRepositoryTest extends IntegrationTestCase
{
    private function repo(): BeneficiaryRepository
    {
        return new BeneficiaryRepository($this->em());
    }

    // ---- fetchByPeriod ---------------------------------------------------

    public function testFetchByPeriodReturnsOnlyBeneficiariesRegisteredForThatPeriod(): void
    {
        $project = $this->createProject('MSPR');
        $period = $this->createPeriod($project);
        $otherPeriod = $this->createPeriod($project, month: 9);

        $registered = $this->createBeneficiary('Registered');
        $this->createRegisteredPeriod($registered, $project, $period, 10000);

        $elsewhere = $this->createBeneficiary('Elsewhere');
        $this->createRegisteredPeriod($elsewhere, $project, $otherPeriod, 10000);

        $result = $this->repo()->fetchByPeriod($period->getId());

        self::assertCount(1, $result);
        self::assertSame($registered->getId(), $result[0]->getId());
    }

    public function testFetchByPeriodExcludesNonNewBeneficiaries(): void
    {
        $project = $this->createProject('MSPR');
        $period = $this->createPeriod($project);

        $active = $this->createBeneficiary('Active', status: Beneficiary::STATUS_NEW);
        $this->createRegisteredPeriod($active, $project, $period, 10000);

        $deleted = $this->createBeneficiary('Deleted', status: Beneficiary::STATUS_DELETED);
        $this->createRegisteredPeriod($deleted, $project, $period, 10000);

        $result = $this->repo()->fetchByPeriod($period->getId());

        self::assertCount(1, $result);
        self::assertSame($active->getId(), $result[0]->getId());
    }

    public function testFetchByPeriodOrdersByLeastReceivedFirst(): void
    {
        $project = $this->createProject('MSPR');
        $period = $this->createPeriod($project);
        $donor = $this->createDonor();

        $funded = $this->createBeneficiary('Funded');
        $this->createRegisteredPeriod($funded, $project, $period, 10000);
        // Confirmed money already received -> should be ordered last.
        $this->createTransaction($donor, $funded, $project, $period, 5000, Transaction::STATUS_CONFIRMED);

        $unfunded = $this->createBeneficiary('Unfunded');
        $this->createRegisteredPeriod($unfunded, $project, $period, 10000);

        $result = $this->repo()->fetchByPeriod($period->getId());

        self::assertCount(2, $result);
        self::assertSame($unfunded->getId(), $result[0]->getId());
        self::assertSame($funded->getId(), $result[1]->getId());
    }

    public function testFetchByPeriodCountsOpenInstructionsButNotReleasedOnes(): void
    {
        $project = $this->createProject('MSPR');
        $period = $this->createPeriod($project);
        $donor = $this->createDonor();

        // Created in the reverse of the expected order, so the id tiebreak cannot pass this.
        $ids = [];
        foreach ([
            'waiting' => [4000, Transaction::STATUS_WAITING_CONFIRMATION],
            'new' => [3000, Transaction::STATUS_NEW],
            'confirmed' => [2000, Transaction::STATUS_CONFIRMED],
            'expired' => [9000, Transaction::STATUS_EXPIRED],
        ] as $name => [$amount, $status]) {
            $beneficiary = $this->createBeneficiary($name);
            $this->createRegisteredPeriod($beneficiary, $project, $period, 10000);
            $this->createTransaction($donor, $beneficiary, $project, $period, $amount, $status);
            $ids[$name] = $beneficiary->getId();
        }

        $order = array_map(static fn (Beneficiary $b) => $b->getId(), $this->repo()->fetchByPeriod($period->getId()));

        self::assertSame([$ids['expired'], $ids['confirmed'], $ids['new'], $ids['waiting']], $order);
    }

    public function testFetchByPeriodLeavesOutTheCovered(): void
    {
        $project = $this->createProject('MSPR');
        $period = $this->createPeriod($project);
        $donor = $this->createDonor();

        // Target 10000. 500 left is the most that still counts as covered.
        $ids = [];
        foreach (['full' => 10000, 'over' => 12000, '500 left' => 9500, '501 left' => 9499] as $name => $amount) {
            $beneficiary = $this->createBeneficiary((string) $name);
            $this->createRegisteredPeriod($beneficiary, $project, $period, 10000);
            $this->createTransaction($donor, $beneficiary, $project, $period, $amount);
            $ids[$name] = $beneficiary->getId();
        }

        $found = array_map(static fn (Beneficiary $b) => $b->getId(), $this->repo()->fetchByPeriod($period->getId()));

        self::assertSame([$ids['501 left']], $found);
    }

    // ---- list filter: Barič ---------------------------------------------

    public function testTheBaricFilterMatchesBeneficiariesWithAFlaggedRegistration(): void
    {
        // The list filters on the joined registration rows (alias rp). With Projekat also
        // set, both conditions have to hold for the same row.
        $msp = $this->createProject('MSP');
        $mspr = $this->createProject('MSPR');
        $mspPeriod = $this->createPeriod($msp);
        $msprPeriod = $this->createPeriod($mspr);

        $mspBaric = $this->createBeneficiary('MSP Baric');
        $this->createRegisteredPeriod($mspBaric, $msp, $mspPeriod, 10000)->isBaric = true;

        $msprBaric = $this->createBeneficiary('MSPR Baric');
        $this->createRegisteredPeriod($msprBaric, $msp, $mspPeriod, 10000);
        $this->createRegisteredPeriod($msprBaric, $mspr, $msprPeriod, 10000)->isBaric = true;

        $notBaric = $this->createBeneficiary('Not Baric');
        $this->createRegisteredPeriod($notBaric, $msp, $mspPeriod, 10000);
        $this->em()->flush();

        $ids = [$mspBaric->getId(), $msprBaric->getId(), $notBaric->getId()];
        $matching = function (array $filter) use ($ids): array {
            $result = $this->repo()->fetchTableData('', $filter, 0, 50, null, [], $ids);
            $found = array_map(fn (Beneficiary $b) => $b->getId(), $result['items']);
            sort($found);

            return $found;
        };

        $both = [$mspBaric->getId(), $msprBaric->getId()];
        sort($both);
        self::assertSame($both, $matching(['rp.isBaric' => '1']));
        self::assertSame([$mspBaric->getId()], $matching(['rp.isBaric' => '1', 'rp.project' => (string) $msp->getId()]));
    }
}
