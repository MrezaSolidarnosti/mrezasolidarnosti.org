<?php

namespace Solidarity\Frontend\Action\Donor;

use League\Plates\Engine;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Config\Config;
use Skeletor\Core\Security\Csrf;
use Skeletor\ThemeSettings\Navigation\Service\Navigation;
use Skeletor\ThemeSettings\SocialLinks\Service\SocialLinks;
use Solidarity\EmailList\Entity\EmailOptOut;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\Frontend\Action\BaseAction;
use Solidarity\Frontend\Service\Session;

/**
 * The newsletter checkbox on the donor's profile page.
 *
 * Donors receive announcement mails unless their address is in email_opt_out, so that table
 * is the setting. The address comes from the logged-in donor, never from the request.
 */
class Newsletter extends BaseAction
{
    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        protected Navigation $navigationService,
        protected SocialLinks $socialLinks,
        Session $session,
        private EmailOptOutRepository $optOuts,
        private Csrf $csrf,
    ) {
        parent::__construct($logger, $config, $template, $this->navigationService, $this->socialLinks, $session);
    }

    public function __invoke(
        \Psr\Http\Message\ServerRequestInterface $request,
        \Psr\Http\Message\ResponseInterface $response
    ) {
        $data = (array) $request->getParsedBody();

        $donor = $this->session->isDonor() ? $this->session->getUser() : null;
        if (!$donor) {
            return $this->returnWithData(
                false,
                ['errors' => ['Morate biti ulogovani da bi izvršili ovu akciju.']],
                401
            );
        }

        if (!$this->csrf->validate($data)) {
            return $this->returnWithData(
                false,
                ['errors' => ['Expired, please try again.'], 'token' => $this->csrf->getToken()],
                400
            );
        }

        $subscribed = (bool) filter_var($data['subscribed'] ?? false, FILTER_VALIDATE_BOOL);
        try {
            if ($subscribed) {
                $this->optOuts->optIn($donor->email);
            } else {
                $this->optOuts->optOut($donor->email, EmailOptOut::SOURCE_PROFILE);
            }
        } catch (\Exception $e) {
            $this->getLogger()->error(sprintf(
                'Newsletter setting failed for donor %d: %s', $this->session->getId(), $e->getMessage()
            ));

            return $this->returnWithData(
                false,
                ['errors' => ['An unexpected error occurred, please try again.'], 'token' => $this->csrf->getToken()],
                400
            );
        }

        return $this->returnWithData(true, ['subscribed' => $subscribed, 'token' => $this->csrf->getToken()]);
    }
}
