<?php

declare(strict_types=1);

namespace Solidarity\Tests\Unit\Donor;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Solidarity\Donor\Entity\PaymentMethod;

#[CoversClass(PaymentMethod::class)]
final class PaymentMethodTest extends TestCase
{
    public function testGetHrTypeReturnsLabelForKnownType(): void
    {
        self::assertSame('Bankovni transfer (lokalni)', PaymentMethod::getHrType(PaymentMethod::TYPE_BANK_TRANSFER));
        self::assertSame('Bankovni transfer (međunarodni)', PaymentMethod::getHrType(PaymentMethod::TYPE_WIRE_TRANSFER));
        self::assertSame('Western Union', PaymentMethod::getHrType(PaymentMethod::TYPE_WESTERN_UNION));
        self::assertSame('Moneygram', PaymentMethod::getHrType(PaymentMethod::TYPE_MONEYGRAM));
    }

    public function testEveryTypeConstantHasALabel(): void
    {
        $types = PaymentMethod::getHrTypes();

        foreach ([
            PaymentMethod::TYPE_BANK_TRANSFER,
            PaymentMethod::TYPE_WIRE_TRANSFER,
            PaymentMethod::TYPE_WESTERN_UNION,
            PaymentMethod::TYPE_MONEYGRAM,
        ] as $type) {
            self::assertArrayHasKey($type, $types);
        }
    }

    public function testGetCurrencyReturnsLabelForKnownCurrency(): void
    {
        self::assertSame('RSD', PaymentMethod::getCurrency(PaymentMethod::CURRENCY_RSD));
        self::assertSame('EUR', PaymentMethod::getCurrency(PaymentMethod::CURRENCY_EUR));
    }

    public function testEveryCurrencyConstantHasALabel(): void
    {
        $currencies = PaymentMethod::getCurrencies();

        self::assertArrayHasKey(PaymentMethod::CURRENCY_RSD, $currencies);
        self::assertArrayHasKey(PaymentMethod::CURRENCY_EUR, $currencies);
    }

    // ---- one total for several methods ----------------------------------------

    public function testTheWholeTotalSitsOnTheMethodUsingTheEnteredCurrency(): void
    {
        self::assertSame(
            [2 => ['amount' => 0, 'currency' => 2], 1 => ['amount' => 5000, 'currency' => 1]],
            PaymentMethod::splitSharedAmount(5000, PaymentMethod::CURRENCY_RSD, [2, 1]),
        );
        self::assertSame(
            [1 => ['amount' => 0, 'currency' => 1], 3 => ['amount' => 50, 'currency' => 2], 4 => ['amount' => 0, 'currency' => 2]],
            PaymentMethod::splitSharedAmount(50, PaymentMethod::CURRENCY_EUR, [1, 3, 4]),
        );
    }

    public function testATotalNoChosenMethodUsesIsConvertedWithoutExceedingIt(): void
    {
        // 5000 / 117.5 = 42.55: 43 EUR would ask for more than the donor entered.
        self::assertSame(42, PaymentMethod::splitSharedAmount(5000, PaymentMethod::CURRENCY_RSD, [2])[2]['amount']);
        self::assertSame(1175, PaymentMethod::splitSharedAmount(10, PaymentMethod::CURRENCY_EUR, [1])[1]['amount']);
    }

    public function testNoMethodsMeansNoRows(): void
    {
        self::assertSame([], PaymentMethod::splitSharedAmount(0, 0, []));
    }
}
