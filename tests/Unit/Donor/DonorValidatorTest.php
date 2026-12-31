<?php

declare(strict_types=1);

namespace Solidarity\Tests\Unit\Donor;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Solidarity\Donor\Validator\Donor as DonorValidator;
use Solidarity\Tests\Stub\CsrfTrueStub;

#[CoversClass(DonorValidator::class)]
final class DonorValidatorTest extends TestCase
{
    public function testValidEmailPasses(): void
    {
        $validator = new DonorValidator(new CsrfTrueStub());

        self::assertTrue($validator->isValid([
            'email' => 'donor@example.com',
            'firstName' => 'Ada',
            'lastName' => 'Lovelace',
        ]));
        self::assertSame([], $validator->getMessages());
    }

    public function testInvalidEmailFails(): void
    {
        $validator = new DonorValidator(new CsrfTrueStub());

        self::assertFalse($validator->isValid([
            'email' => 'not-an-email',
            'firstName' => 'Ada',
            'lastName' => 'Lovelace',
        ]));
        self::assertArrayHasKey('email', $validator->getMessages());
    }

    public function testTheSameMethodTwiceForOneProjectIsRejected(): void
    {
        $validator = new DonorValidator(new CsrfTrueStub());

        self::assertFalse($validator->isValid($this->withMethods([1, 3, 1], [2, 3, 1], [1, 3, 1])));
        self::assertArrayHasKey('paymentMethods', $validator->getMessages());
    }

    public function testMethodsThatDifferInProjectTypeOrFrequencyPass(): void
    {
        $validator = new DonorValidator(new CsrfTrueStub());

        self::assertTrue($validator->isValid($this->withMethods([1, 3, 1], [2, 3, 1], [1, 4, 1], [1, 3, 0])));
    }

    /** @param array{int, int, int} ...$methods project, type, monthly */
    private function withMethods(array ...$methods): array
    {
        return [
            'email' => 'donor@example.com',
            'firstName' => 'Ada',
            'lastName' => 'Lovelace',
            'paymentMethods' => array_map(
                static fn (array $m) => ['project' => $m[0], 'type' => $m[1], 'monthly' => $m[2], 'amount' => 10],
                $methods,
            ),
        ];
    }
}
