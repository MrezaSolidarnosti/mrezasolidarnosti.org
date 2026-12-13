<?php

namespace Solidarity\Donor\Filter;

use Skeletor\Core\Validator\ValidatorException;
use Skeletor\Core\Security\Csrf;

class DonorProfileData
{
    public function __construct()
    {
    }

    public function filter($postData): array
    {
        $data = [
            'id' => filter_var($postData['id'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'email' => trim($postData['email'] ?? ''),
            'firstName' => trim($postData['firstName'] ?? ''),
            'lastName' => trim($postData['lastName'] ?? ''),
            // Absent = the form had no checkbox (donor not eligible) -> null, leave stored value.
            // The form posts a hidden 0 ahead of the checkbox, so unticking arrives as 0.
            'affectedByBarich' => array_key_exists('affectedByBarich', $postData)
                ? (bool) filter_var($postData['affectedByBarich'], FILTER_VALIDATE_BOOL)
                : null,
            Csrf::TOKEN_NAME => $postData[Csrf::TOKEN_NAME] ?? '',
        ];

        unset($data[Csrf::TOKEN_NAME]);

        return $data;
    }
}