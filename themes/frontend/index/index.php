<?php $this->layout('layout::standard') ?>

<?php
/*
 * Barič support notice.
 *
 * Hardcoded on purpose rather than built as a block: it is a one-off announcement tied to a
 * single event, and it sits above the page's own content rather than inside it. Remove this
 * whole section (and #baricNoticeDialog below) when the call for applications closes.
 */
?>
<section class="baricNotice">
    <div class="baricNoticeText">
        <h2><?=$this->t('Donatori iz Bariča i okoline - prijavite se za podršku')?></h2>
        <p><?=$this->t('Ako ste do sada donirali Mreži, a pretrpeli ste posledice eksplozije u Bariču, javite nam se.')?></p>
    </div>
    <div class="baricNoticeActions">
        <a class="buttonPrimary"
           href="<?=$this->localizeUrl('/logovanje?baric=1')?>"
           title="<?=$this->t('Prijavi se za podršku')?>"><?=$this->t('Prijavi se za podršku')?></a>
        <button type="button" class="baricNoticeInfo" aria-haspopup="dialog" aria-controls="baricNoticeDialog">
            <?=$this->t('Šta to znači?')?>
        </button>
    </div>
</section>

<dialog id="baricNoticeDialog" class="baricNoticeDialog" aria-labelledby="baricNoticeDialogTitle">
    <h2 id="baricNoticeDialogTitle"><?=$this->t('Koji donatori mogu da se prijave?')?></h2>
    <p><?=$this->t('Prijava za podršku namenjena je donatorima Mreže solidarnosti iz Bariča i okoline koji su pretrpeli posledice eksplozije.')?></p>

    <h3><?=$this->t('MOŽETE DA SE PRIJAVITE AKO')?></h3>
    <ul class="baricNoticeChecks">
        <li>
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M2 8.5L6 12.5L14 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span><?=$this->t('ste <strong>donirali kroz Mrežu</strong> – prosveti, akademskoj zajednici ili ljudima koji su trpeli represiju')?></span>
        </li>
        <li>
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M2 8.5L6 12.5L14 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span><?=$this->t('živite <strong>u Bariču ili okolini</strong> i ste pretrpeli <strong>posledice eksplozije</strong>')?></span>
        </li>
    </ul>

    <h3><?=$this->t('KAKO STIŽE POMOĆ')?></h3>
    <ol class="baricNoticeSteps">
        <li><?=$this->t('Prijavite se na svoj profil i pošaljite prijavu u delu „Korisnički podaci“.')?></li>
        <li><?=$this->t('Mreža proverava vašu prijavu.')?></li>
        <li><?=$this->t('Donatori vam šalju pomoć direktno, od čoveka čoveku.')?></li>
    </ol>

    <div class="baricNoticeDialogActions">
        <a class="buttonPrimary"
           href="<?=$this->localizeUrl('/logovanje?baric=1')?>"
           title="<?=$this->t('Prijavite se')?>"><?=$this->t('Prijavite se')?></a>
        <button type="button" class="buttonSecondary baricNoticeDialogClose"><?=$this->t('Zatvori')?></button>
    </div>
</dialog>

<?php
/*
 * Barič appeal. Hardcoded alongside the notice strip above and removed together with it.
 * The letter it links to is its own hardcoded action (Frontend\Action\BaricLetter).
 */
?>
<section class="baricHero">
    <span class="baricHeroBadge"><?=$this->t('HITNA AKCIJA')?></span>
    <h2><?=$this->t('Solidarnost za Barič')?></h2>

    <div class="baricHeroIntro">
        <p><?=$this->t('Tragični događaj u Bariču traži da reagujemo bez odlaganja. Ono što smo zajedno izgradili sada stavljamo u službu ljudi kojima je pomoć potrebna.')?></p>
        <a class="baricHeroDonate"
           href="<?=$this->localizeUrl('/doniraj')?>"
           title="<?=$this->t('Doniraj za Barič')?>"><?=$this->t('Doniraj za Barič')?></a>
    </div>

    <h3 class="baricHeroLabel"><?=$this->t('KOME IDE PODRŠKA')?></h3>
    <ul class="baricHeroGroups">
        <li>
            <span class="baricHeroIcon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M12 20s-7-4.35-7-9a4 4 0 0 1 7-2.65A4 4 0 0 1 19 11c0 4.65-7 9-7 9z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                </svg>
            </span>
            <h4><?=$this->t('Donatori Mreže')?></h4>
            <p><?=$this->t('iz Bariča i okoline koji su pretrpeli posledice eksplozije')?></p>
        </li>
        <li>
            <span class="baricHeroIcon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M4 10.5 12 5l8 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6 10.5V20h12v-9.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M10 20v-4h4v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <h4><?=$this->t('Školska zajednica')?></h4>
            <p><?=$this->t('zaposleni, učenici, roditelji i ostali članovi mikrozajednice')?></p>
        </li>
        <li>
            <span class="baricHeroIcon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M2 9l10-4 10 4-10 4-10-4z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    <path d="M6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <h4><?=$this->t('Akademska zajednica')?></h4>
            <p><?=$this->t('nastavno i nenastavno osoblje na visokoškolskim ustanovama i studenti')?></p>
        </li>
    </ul>

    <ul class="baricHeroNotes">
        <li>
            <h4><?=$this->t('Kako funkcioniše')?></h4>
            <p><?=$this->t('Bez centralnog fonda. Vi birate iznos i kategoriju donacije, a novac ide direktno od čoveka čoveku.')?></p>
        </li>
        <li>
            <h4><?=$this->t('Ko može da pomogne')?></h4>
            <p><?=$this->t('Svi građani, u zemlji i dijaspori, bez obzira na to da li su ranije bili deo Mreže.')?></p>
        </li>
    </ul>

    <a class="baricHeroLetter" href="<?=$this->localePath('/pismo-mreze-solidarnosti-za-baric')?>">
        <?=$this->t('Pročitajte pismo Mreže solidarnosti')?>
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </a>
</section>

<?php if(isset($data['content'])):?>
    <?= $data['content'];?>
<?php endif;?>
