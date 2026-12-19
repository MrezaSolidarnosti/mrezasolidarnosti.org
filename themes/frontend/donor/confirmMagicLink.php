<?php $this->layout('layout::standard') ?>
<?php
/**
 * Second step of the magic-link login.
 *
 * The link in the email only gets you here; the token is spent by the POST below. Mobile mail
 * clients and in-app browsers fetch links to build previews, and the token is single-use — so
 * when the GET consumed it, that prefetch logged nobody in and burned the link before the
 * donor could tap it. Tokens were being used up 14 seconds after being issued, which is not a
 * person reading their email.
 *
 * Prefetchers issue GET, never POST, so putting the consumption behind a form makes this
 * immune rather than merely less likely.
 *
 * No CSRF field on purpose: the magic-link token *is* the credential, and anyone able to
 * forge this request would have to already possess it.
 */
?>
<div id="confirmMagicLink" class="textHero lowGapForm">
    <h1><?=$this->t('Uloguj se')?></h1>
    <p><?=$this->t('Kliknite na dugme ispod da biste se ulogovali.')?></p>

    <?php // $data, not $token: Html::respond() renders with ['data' => $data], so everything
    // passed in arrives under that key. Reading $token directly gave an undefined
    // variable, posted an empty field, and every login failed with "invalid token".
    //
    // Plain path, not localizeUrl(): /donor/verifyEmail is not locale-prefixed, so a
    // donor browsing under /en/ would have posted to a path with no route. ?>
    <form method="post" action="/donor/verifyEmail">
        <input type="hidden" name="token" value="<?=$this->e($data['token'])?>">
        <?php if (!empty($data['baric'])): // from the Barič CTA, see VerifyEmail ?>
            <input type="hidden" name="baric" value="1">
        <?php endif; ?>
        <?php if (!empty($data['donate'])): // land on the donate page, see VerifyEmail ?>
            <input type="hidden" name="donate" value="1">
        <?php endif; ?>
        <button type="submit" class="buttonPrimary centered"><?=$this->t('Uloguj se')?></button>
    </form>
</div>