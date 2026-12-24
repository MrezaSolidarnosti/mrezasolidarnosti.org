<?php

namespace Solidarity\Donor\Filter;

use Skeletor\Core\Security\Csrf;

class DonorDonationData
{
    public function filter($postData): array
    {
        $methods = is_array($postData['methods'] ?? null) ? $postData['methods'] : [];
        $amount = trim((string) ($postData['amount'] ?? ''));

        return [
            'donorId' => filter_var($postData['donorId'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'project' => filter_var($postData['project'] ?? null, FILTER_VALIDATE_INT) ?: null,
            // null means "left blank"; something typed that is not a whole number is 0, so the
            // validator refuses it instead of reading it as an empty form.
            'amount' => $amount === '' ? null : (filter_var($amount, FILTER_VALIDATE_INT) ?: 0),
            'currency' => filter_var($postData['currency'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'methods' => array_values(array_unique(array_map(
                static fn ($method) => (int) filter_var($method, FILTER_VALIDATE_INT),
                $methods
            ))),
            // A page opened before the single-amount form posts payment[type][value]. Read as
            // the new shape that is an empty form, which would erase the donor's pledge.
            'outdatedForm' => isset($postData['payment']),
            Csrf::TOKEN_NAME => $postData[Csrf::TOKEN_NAME] ?? '',
        ];
    }
}
