<?php

namespace Solidarity\Donor\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Skeletor\Core\Entity\Timestampable;
use Solidarity\Transaction\Entity\Project;
use Solidarity\Transaction\Entity\Transaction;

#[ORM\Entity]
#[ORM\Table(name: 'donorPaymentMethod')]
class PaymentMethod
{
    use Timestampable;

    const TYPE_BANK_TRANSFER = 1;
    const TYPE_WIRE_TRANSFER = 2;
    const TYPE_WESTERN_UNION = 3;
    const TYPE_MONEYGRAM = 4;

    const CURRENCY_RSD = 1;
    const CURRENCY_EUR = 2;

    #[ORM\Column(type: Types::SMALLINT)]
    public int $type;

    #[ORM\Column(type: Types::INTEGER)]
    public int $amount;

    #[ORM\Column(type: Types::SMALLINT)]
    public int $monthly;

    /**
     * No longer read: the cron now uses every one-time pledge (monthly = 0) until it is spent,
     * see Transaction::createBalancedForDonor(). It used to do so only for rows flagged here.
     */
    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 0])]
    public int $allocateUntilSpent = 0;

    /**
     * This row and the donor's other flagged rows for the same project share ONE budget.
     *
     * The donate form asks for a single total and any number of payment methods. One row
     * carries the whole amount and the rest carry 0 (see splitSharedAmount()), so summing
     * amounts still gives what the donor pledged. Whatever is spent through any of the
     * methods comes off the shared total.
     */
    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 0])]
    public int $sharedAmount = 0;

    #[ORM\ManyToOne(targetEntity: Donor::class, inversedBy: 'paymentMethods')]
    #[ORM\JoinColumn(nullable: false)]
    public Donor $donor;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: false)]
    public Project $project;

    #[ORM\Column(type: Types::SMALLINT)]
    public int $currency;

    /** The currency a payment type's amounts are kept in: dinars by bank transfer, else euros. */
    public static function currencyForType(int $type): int
    {
        return $type === self::TYPE_BANK_TRANSFER ? self::CURRENCY_RSD : self::CURRENCY_EUR;
    }

    /**
     * Turn one total into a row per payment type: the first type that uses the entered
     * currency carries all of it, the others 0.
     *
     * When no chosen type uses that currency the total is converted. Dinars round down to
     * whole euros, so the donor is never asked for more than they entered.
     *
     * @param int[] $types
     * @return array<int, array{amount: int, currency: int}> keyed by payment type
     */
    public static function splitSharedAmount(int $amount, int $currency, array $types): array
    {
        if (!$types) {
            return [];
        }

        $lead = reset($types);
        foreach ($types as $type) {
            if (self::currencyForType($type) === $currency) {
                $lead = $type;
                break;
            }
        }

        if (self::currencyForType($lead) !== $currency) {
            $amount = $currency === self::CURRENCY_EUR
                ? Transaction::eurToRsd($amount)
                : (int) floor($amount / Transaction::EUR_TO_RSD_RATE);
        }

        $rows = [];
        foreach ($types as $type) {
            $rows[$type] = [
                'amount' => $type === $lead ? $amount : 0,
                'currency' => self::currencyForType($type),
            ];
        }

        return $rows;
    }

    public static function getHrTypes(): array
    {
        return array(
            self::TYPE_BANK_TRANSFER => 'Bankovni transfer (lokalni)',
            self::TYPE_WIRE_TRANSFER => 'Bankovni transfer (međunarodni)',
            self::TYPE_WESTERN_UNION => 'Western Union',
            self::TYPE_MONEYGRAM => 'Moneygram',
        );
    }

    public static function getHrType($type): string
    {
        return static::getHrTypes()[$type];
    }

    public static function getCurrencies(): array
    {
        return [
            self::CURRENCY_RSD => 'RSD',
            self::CURRENCY_EUR => 'EUR',
        ];
    }

    public static function getCurrency(int $currency): string
    {
        return static::getCurrencies()[$currency];
    }
}