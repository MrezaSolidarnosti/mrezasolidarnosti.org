<?php

namespace Solidarity\Frontend\Action\Donor;

use League\Plates\Engine;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Config\Config;
use Skeletor\Core\Security\Csrf;
use Skeletor\ThemeSettings\Navigation\Service\Navigation;
use Skeletor\ThemeSettings\SocialLinks\Service\SocialLinks;
use Solidarity\Frontend\Action\BaseAction;
use Solidarity\Frontend\Service\Session;

/**
 * Submits or withdraws the donor's Barič support application from the profile page card.
 *
 * Separate from UpdateProfileData because the card sits outside the name form: going
 * through that endpoint would mean posting (and saving) the name fields as a side effect of
 * applying. Answers true on submit and false on withdrawal.
 */
class BaricApplication extends BaseAction
{
    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        private \Solidarity\Donor\Service\Donor $donor,
        protected Navigation $navigationService,
        protected SocialLinks $socialLinks,
        Session $session,
        private Csrf $csrf,
    ) {
        parent::__construct($logger, $config, $template, $this->navigationService, $this->socialLinks, $session);
    }

    public function __invoke(
        \Psr\Http\Message\ServerRequestInterface $request,
        \Psr\Http\Message\ResponseInterface $response
    ) {
        $data = $request->getParsedBody();

        if (!$this->session->isDonor()) {
            return $this->returnWithData(
                false,
                ['errors' => ['Morate biti ulogovani da bi izvršili ovu akciju.']],
                401
            );
        }

        // CSRF lives in the validators for the other donor endpoints; this one has no
        // validator of its own, so it is checked here.
        if (!$this->csrf->validate($data)) {
            return $this->returnWithData(
                false,
                ['errors' => ['Expired, please try again.'], 'token' => $this->csrf->getToken()],
                400
            );
        }

        $success = true;
        $statusCode = 200;
        $responseData = [];
        try {
            $this->donor->setAffectedByBarich(
                $this->session->getId(),
                (bool) filter_var($data['affectedByBarich'] ?? false, FILTER_VALIDATE_BOOL)
            );
        } catch (\Exception $e) {
            $success = false;
            $statusCode = 400;
            $responseData['errors'][] = 'An unexpected error occurred, please try again.';
        }

        $responseData['token'] = $this->csrf->getToken();

        return $this->returnWithData($success, $responseData, $statusCode);
    }
}
