<?php

namespace Solidarity\Donor\Filter;

use Skeletor\Core\Filter\Str;

use Doctrine\ORM\EntityManagerInterface;
use Skeletor\Core\Filter\FilterInterface;
use Skeletor\User\Service\Session;
use Skeletor\Core\Security\Csrf;
use Skeletor\Core\Validator\ValidatorException;
class Donor implements FilterInterface
{

    public function __construct(private \Solidarity\Donor\Validator\Donor $validator)
    {
    }

    public function getErrors()
    {
        return $this->validator->getMessages();
    }

    public function filter($postData): array
    {
        $alnum = static fn ($v) => Str::alnum((string) $v, true);

        $data = [
            'id' => (isset($postData['id'])) ? (int) ($postData['id']) : null,
            'email' => $postData['email'],
            'firstName' => $postData['firstName'],
            'lastName' => $postData['lastName'],
            'wantsToDonateTo' => $postData['wantsToDonateTo'],
            'comment' => $postData['comment'],
            'isActive' => $postData['isActive'],
            'projects' => $postData['projects'],
            'status' => (isset($postData['status'])) ? $postData['status'] : 1,
            Csrf::TOKEN_NAME => $postData[Csrf::TOKEN_NAME],
        ];

        // Barič: a ticked box is "yes"; an unticked one is "no" only if the donor had already
        // answered (affectedByBarichWas, from the form). Otherwise the key stays absent so
        // AbstractFactory leaves the column alone and NULL keeps meaning "never answered".
        if (!empty($postData['affectedByBarich'])) {
            $data['affectedByBarich'] = true;
        } elseif (($postData['affectedByBarichWas'] ?? '') !== '') {
            $data['affectedByBarich'] = false;
        }

        // "Barič mail sent": only the admin form posts the companion hidden field, so any other
        // caller of this filter leaves the column alone instead of resetting it to "no".
        if (array_key_exists('baricMailSentShown', $postData)) {
            $data['baricMailSent'] = !empty($postData['baricMailSent']);
        }

        // Parse paymentMethods rows from form
        // JS sends: paymentMethods[idx][project], paymentMethods[idx][paymentType],
        //           paymentMethods[idx][monthly], paymentMethods[idx][amount], paymentMethods[idx][currency]
        $paymentMethods = [];
        if (isset($postData['paymentMethods']) && is_array($postData['paymentMethods'])) {
            foreach ($postData['paymentMethods'] as $row) {
                if (empty($row['paymentType']) || $row['paymentType'] === '-1') {
                    continue;
                }
                if (empty($row['project']) || $row['project'] === '-1') {
                    continue;
                }
                $paymentMethods[] = [
                    'project' => (int) $row['project'],
                    'type' => (int) $row['paymentType'],
                    'monthly' => (int) ($row['monthly'] ?? 0),
                    'amount' => (int) ($row['amount'] ?? 0),
                    'currency' => (int) ($row['currency'] ?? \Solidarity\Donor\Entity\PaymentMethod::CURRENCY_RSD),
                    'sharedAmount' => (int) !empty($row['sharedAmount']),
                ];
            }
        }
        $data['paymentMethods'] = $paymentMethods;

        if (!$this->validator->isValid($data)) {
            throw new ValidatorException();
        }
        unset($data[Csrf::TOKEN_NAME]);

        return $data;
    }

}