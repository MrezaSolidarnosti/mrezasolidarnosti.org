<?php

namespace Solidarity\Donor\Validator;

use Solidarity\Donor\Entity\PaymentMethod;
use Solidarity\Transaction\Entity\Transaction;
use Skeletor\Core\Security\Csrf;

class DonorDonationData
{
    private const MIN_RSD = 500;
    private const MIN_EUR = 10;

    private array $messages = [];
    public function __construct(private Csrf $csrf)
    {

    }

    public function isValid(array $data): bool
    {
        $valid = true;
        $this->messages = [];

        if (!$this->csrf->validate($data)) {
            $this->messages['general'][] = 'Expired, please try again.';
            $valid = false;
        }

        if($data['project'] !== -1 && $data['project'] !== 1 && $data['project'] !== 2) {
            $this->messages['project'][] = 'Project does not exist.';
            $valid = false;
        }

        if ($data['outdatedForm']) {
            $this->messages['general'][] = 'Stranica je u međuvremenu izmenjena. Osvežite je i pokušajte ponovo.';
            return false;
        }

        // Nothing chosen and nothing entered: how a donor withdraws a monthly pledge.
        if (!$data['methods'] && $data['amount'] === null) {
            return $valid;
        }

        if (!$data['methods']) {
            $this->messages['paymentType'][] = 'Izaberite bar jedan način plaćanja.';
            $valid = false;
        }
        if (array_diff($data['methods'], array_keys(PaymentMethod::getHrTypes()))) {
            $this->messages['paymentType'][] = 'Payment type not supported.';
            $valid = false;
        }
        if (!array_key_exists((int) $data['currency'], PaymentMethod::getCurrencies())) {
            $this->messages['currency'][] = 'Currency not supported.';
            return false;
        }
        if (!$data['amount']) {
            $this->messages['paymentAmount'][] = 'Payment amount is required.';
            return false;
        }

        $minimum = self::minimumAmount($data['currency'], $data['methods']);
        if ($data['amount'] < $minimum) {
            $this->messages['paymentAmount'][] = sprintf(
                'Minimum amount for %s is %s.',
                PaymentMethod::getCurrency($data['currency']),
                $minimum
            );
            $valid = false;
        }

        return $valid;
    }

    /**
     * Foreign transfers start at 10 EUR, bank transfers at 500 RSD. An amount in dinars that
     * can only go abroad therefore has to be worth 10 EUR. Form.js mirrors this rule.
     *
     * @param int[] $methods
     */
    public static function minimumAmount(int $currency, array $methods): int
    {
        if ($currency === PaymentMethod::CURRENCY_EUR) {
            return self::MIN_EUR;
        }

        return !$methods || in_array(PaymentMethod::TYPE_BANK_TRANSFER, $methods, true)
            ? self::MIN_RSD
            : Transaction::eurToRsd(self::MIN_EUR);
    }

    public function getMessages(): array
    {
        return $this->messages;
    }
}