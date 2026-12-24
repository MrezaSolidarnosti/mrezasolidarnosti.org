<?php

namespace Solidarity\Frontend\Action\Donor;

use League\Plates\Engine;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Config\Config;
use Skeletor\Core\Login\Service\Login;
use Skeletor\Core\Security\Csrf;
use Skeletor\ThemeSettings\Navigation\Service\Navigation;
use Skeletor\ThemeSettings\SocialLinks\Service\SocialLinks;
use Solidarity\Backend\Service\Redaction;
use Solidarity\Donor\Service\Donor;
use Solidarity\EmailList\Repository\EmailListRepository;
use Solidarity\Frontend\Action\BaseAction;
use Solidarity\Frontend\Service\Session;

/**
 * The donor deleting their own profile. Permanent.
 *
 * Same erasure as the dashboard's delete (Redaction): the donor and their pledges go, their
 * transactions stay without a name so the totals hold. The newsletter signup goes too. A row
 * in email_opt_out is kept on purpose: the address may also belong to a delegate, and
 * forgetting an opt-out would mean mailing somebody who asked us to stop.
 */
class DeleteProfile extends BaseAction
{
    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        private Donor $donor,
        protected Navigation $navigationService,
        protected SocialLinks $socialLinks,
        Session $session,
        private Redaction $redaction,
        private EmailListRepository $emailList,
        private Login $loginService,
        private Csrf $csrf,
    ) {
        parent::__construct($logger, $config, $template, $this->navigationService, $this->socialLinks, $session);
    }

    public function __invoke(
        \Psr\Http\Message\ServerRequestInterface $request,
        \Psr\Http\Message\ResponseInterface $response
    ) {
        $data = (array) $request->getParsedBody();

        if (!$this->session->isDonor()) {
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

        $id = $this->session->getId();
        try {
            // Null when it was already deleted elsewhere; then only the logout is left to do.
            $donor = $this->donor->getById($id);
            if ($donor) {
                // Signup first: if the erasure then fails, the donor can simply try again.
                $this->emailList->deleteByEmail($donor->email);
                $this->redaction->redactDonor($donor);
            }
        } catch (\Exception $e) {
            $this->getLogger()->error(sprintf('Profile deletion failed for donor %d: %s', $id, $e->getMessage()));

            return $this->returnWithData(
                false,
                ['errors' => ['An unexpected error occurred, please try again.'], 'token' => $this->csrf->getToken()],
                400
            );
        }

        $this->loginService->logout();

        return $this->returnWithData();
    }
}
