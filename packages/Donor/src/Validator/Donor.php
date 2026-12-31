<?php

namespace Solidarity\Donor\Validator;

use Skeletor\Core\Validator\ValidatorInterface;
use Skeletor\Core\Security\Csrf;
use Solidarity\Donor\Entity\PaymentMethod;

/**
 * Class Client.
 * User validator.
 *
 * @package Fakture\Client\Validator
 */
class Donor implements ValidatorInterface
{

    /**
     * @var Csrf
     */
    private $csrf;

    private $messages = [];

    /**
     * User constructor.
     *
     * @param Csrf $csrf
     */
    public function __construct(Csrf $csrf)
    {
        $this->csrf = $csrf;
    }

    /**
     * Validates provided data, and sets errors with Flash in session.
     *
     * @param $data
     *
     * @return bool
     */
    public function isValid(array $data): bool
    {
        $valid = true;
        $this->messages = [];
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->messages['email'][] = 'Uneta email adresa nije ispravna. ' . $data['email'];
            $valid = false;
        }

        $firstName = trim($data['firstName'] ?? '');
        if ($firstName === '') {
            $this->messages['firstName'][] = 'First name is required';
        }

        if (strlen($firstName) < 2) {
            $this->messages['firstName'][] = 'First name must be at least 2 characters long';
        }

        $lastName = trim($data['lastName'] ?? '');
        if ($lastName === '') {
            $this->messages['lastName'][] = 'Last name is required';
        }

        if (strlen($lastName) < 2) {
            $this->messages['lastName'][] = 'Last name must be at least 2 characters long';
        }

        // The allocator adds such rows up, so the donor would be asked for both amounts. A monthly
        // and a one-time pledge through the same method are two different things and may coexist.
        $seen = [];
        foreach ($data['paymentMethods'] ?? [] as $row) {
            $key = $row['project'] . '-' . $row['type'] . '-' . $row['monthly'];
            if (isset($seen[$key])) {
                $this->messages['paymentMethods'][] = sprintf(
                    'Način plaćanja "%s" je unet više puta za isti projekat. Ostavite samo jedan.',
                    PaymentMethod::getHrTypes()[$row['type']] ?? $row['type']
                );
                $valid = false;
                break;
            }
            $seen[$key] = true;
        }

        if (!$this->csrf->validate($data)) {
            $this->messages['general'][] = 'Expired, please try again.';
            $valid = false;
        }

        return $valid;
    }

    /**
     * Hack used for testing
     *
     * @return string
     */
    public function getMessages(): array
    {
        return $this->messages;
    }
}
