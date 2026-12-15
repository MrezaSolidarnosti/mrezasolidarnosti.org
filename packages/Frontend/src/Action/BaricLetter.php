<?php

namespace Solidarity\Frontend\Action;

use League\Plates\Engine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface as Logger;
use Skeletor\Core\Config\Config;
use Skeletor\ThemeSettings\Navigation\Service\Navigation;
use Skeletor\ThemeSettings\SocialLinks\Service\SocialLinks;
use Solidarity\Frontend\Service\Locale;
use Solidarity\Frontend\Service\Session;

/**
 * The Barič appeal letter at /pismo-mreze-solidarnosti-za-baric.
 *
 * Hardcoded, like the homepage strip and appeal card that link to it: the text is fixed and
 * tied to one event, so it lives in a template rather than as a page in the editor. The
 * route is locale-agnostic (Locale::detectFromRequest strips the prefix before routing), so
 * /en/pismo-mreze-solidarnosti-za-baric renders the same template with t() supplying the English.
 * Remove this action, its route and themes/frontend/baric/letter.php together with the
 * homepage banner when the appeal closes.
 */
class BaricLetter extends BaseAction
{
    public const SLUG = '/pismo-mreze-solidarnosti-za-baric';

    public function __construct(
        Logger $logger,
        Config $config,
        Engine $template,
        protected Navigation $navigationService,
        protected SocialLinks $socialLinks,
        Session $session,
        protected Locale $locale,
    ) {
        parent::__construct($logger, $config, $template, $this->navigationService, $this->socialLinks, $session);
    }

    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): \GuzzleHttp\Psr7\Response {
        $this->setGlobalVariable(
            'title',
            'Pismo Mreže solidarnosti - ' . $this->getConfig()->siteName
        );
        $this->setGlobalVariable(
            'description',
            'Pismo Mreže solidarnosti povodom eksplozije u Bariču i poziv na solidarnost.'
        );
        $this->setGlobalVariable(
            'canonical',
            $this->getConfig()->offsetGet('baseUrl') . $this->locale->localize(static::SLUG)
        );

        return $this->respond('baric/letter');
    }
}
