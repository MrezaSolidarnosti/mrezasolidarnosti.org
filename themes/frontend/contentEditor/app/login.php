<?php if(isset($block)): ?>
    <?php
    // Arriving from the Barič CTA (?baric=1, see PageAction): same form, different framing -
    // the visitor came to confirm an application, not to browse their profile. The Barič
    // variant puts the whole thing in one card instead of a page hero plus a form panel.
    $baricLogin = !empty($isBaricRequest);
    ?>
    <?php if($baricLogin): ?>
        <div class="baricLoginWrapper">
            <div class="baricLoginCard">
                <span class="baricLoginBadge">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 20s-7-4.35-7-9a4 4 0 0 1 7-2.65A4 4 0 0 1 19 11c0 4.65-7 9-7 9z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    </svg>
                    <?=$this->t('Barič · potvrda')?>
                </span>
                <h1><?=$this->t('Uloguj se da potvrdiš')?></h1>
                <p><?=$this->t('Posle prijave vodimo te pravo na potvrdu — ne moraš ništa da tražiš po profilu.')?></p>
                <div id="loginAction">
                    <div class="actionStep">
                        <?=$this->insert('partialsGlobal::loginForm', [
                            'block' => ['buttonText' => $this->t('Uloguj se i nastavi')] + $block,
                            'placeholder' => 'ime@primer.rs',
                        ])?>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="textHero noGap lowGapForm">
            <h1><?=htmlentities($block['title'] ?? '')?></h1>
            <p><?=nl2br(htmlentities($block['description'] ?? ''))?></p>
        </div>
        <div class="actionWrapper withSpacing mediumGapAction gray" id="loginAction">
            <div class="actionStep">
                <h3><?=htmlentities($block['subtitle'] ?? '')?></h3>
                <?=$this->insert('partialsGlobal::loginForm', ['block' => $block])?>
            </div>
        </div>
    <?php endif; ?>
    <script type="module" src="<?=FRONT_ASSET_URL?>/js/login.js?v=0.0.3"></script>
<?php endif; ?>
