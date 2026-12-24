<?php

namespace Solidarity\Frontend\Action;

use League\Plates\Engine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Config\Config;
use Skeletor\ThemeSettings\Navigation\Service\Navigation;
use Skeletor\ThemeSettings\SocialLinks\Service\SocialLinks;
use Solidarity\EmailList\Entity\EmailOptOut;
use Solidarity\EmailList\Repository\EmailOptOutRepository;
use Solidarity\EmailList\Service\UnsubscribeLink;
use Solidarity\Frontend\Service\Session;

/**
 * Opting out of announcement mails, from the link in their footer. No login.
 *
 * GET only shows a confirm button and the POST does the work, because mail clients fetch
 * links to build previews (same reason as Donor\VerifyEmail).
 *
 * The mail program's own unsubscribe button POSTs straight to the link from the
 * List-Unsubscribe header (RFC 8058): token in the query, List-Unsubscribe=One-Click in the
 * body, no cookies. So there is deliberately no CSRF check - the token is the credential.
 */
class Unsubscribe extends BaseAction
{
    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        protected Navigation $navigationService,
        protected SocialLinks $socialLinks,
        Session $session,
        private UnsubscribeLink $link,
        private EmailOptOutRepository $optOuts,
    ) {
        parent::__construct($logger, $config, $template, $this->navigationService, $this->socialLinks, $session);
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $body = (array) $request->getParsedBody();
        $token = $body['token'] ?? $request->getQueryParams()['token'] ?? '';
        $token = is_string($token) ? $token : '';
        $email = $this->link->emailFrom($token);

        $this->setGlobalVariable('title', 'Odjava sa liste - ' . $this->getConfig()->siteName);

        if ($email === null) {
            return $this->respond('emaillist/unsubscribe', ['state' => 'invalid'])->withStatus(404);
        }

        if (strtoupper($request->getMethod()) === 'POST') {
            $oneClick = ($body['List-Unsubscribe'] ?? '') === 'One-Click';
            $this->optOuts->optOut($email, $oneClick ? EmailOptOut::SOURCE_ONE_CLICK : EmailOptOut::SOURCE_LINK);

            return $this->respond('emaillist/unsubscribe', ['state' => 'done', 'email' => $email]);
        }

        return $this->respond('emaillist/unsubscribe', [
            'state' => $this->optOuts->isOptedOut($email) ? 'done' : 'confirm',
            'email' => $email,
            'token' => $token,
        ]);
    }
}
