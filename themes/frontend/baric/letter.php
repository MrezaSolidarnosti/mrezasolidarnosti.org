<?php $this->layout('layout::standard') ?>

<div class="baricLetterPage">
<section class="baricLetter">
    <a class="baricLetterBack" href="<?=$this->localePath('/')?>">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M13 8H3M7 4L3 8l4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <?=$this->t('Nazad na početnu')?>
    </a>

    <span class="baricLetterBadge"><?=$this->t('SOLIDARNOST ZA BARIČ')?></span>
    <h1><?=$this->t('Pismo Mreže solidarnosti')?></h1>

    <article class="baricLetterBody">
        <h2><?=$this->t('Dragi svi,')?></h2>

        <p><?=$this->t('Mreža solidarnosti nastala je iz uverenja da kao zajednica možemo mnogo kada smo spremni da brinemo jedni o drugima. Tokom dosadašnjeg rada izgradili smo poverenje, uspostavili mehanizme neposredne podrške i pokazali da solidarnost može biti snažan pokretač društvenih promena.')?></p>

        <p><?=$this->t('Želimo da nastavimo da gradimo takvu zajednicu, proširujući okvire delovanja Mreže, ali ostajući dosledni vrednostima i principima na kojima je nastala.')?></p>

        <p><?=$this->t('Tragični događaj u Bariču nametnuo je potrebu da reagujemo bez odlaganja i da ono što smo do sada zajedno izgradili stavimo u službu ljudi kojima je u ovom trenutku pomoć potrebna.')?></p>

        <p><?=$this->t('Podršku ćemo u ovoj situaciji usmeriti na ljude iz Bariča i okoline koji su deo Mreže solidarnosti: naše dosadašnje donatore koji su pretrpeli posledice eksplozije, kao i zaposlene u školskim kolektivima i pripadnike akademske zajednice. To uključuje nastavno i nenastavno osoblje škola i visokoškolskih ustanova, kao i studente.')?></p>

        <p><?=$this->t('Mreža nastavlja da funkcioniše po svom specifičnom modelu rada, zasnovanom na principu neposredne podrške, koji omogućava da se ljudi kojima je pomoć potrebna direktno povežu sa onima koji žele da im pomognu. Posredstvom Mreže možete da odredite iznos i kategoriju svoje donacije, a podrška se organizuje kroz postojeće mreže i zajednice, bez centralnog fonda. Tako se donacije brzo usmeravaju tamo gde su potrebne, od čoveka čoveku (peer-to-peer).')?></p>

        <p><?=$this->t('Podršku posredstvom Mreže mogu pružiti svi naši građani, u zemlji i dijaspori, bez obzira na to da li su ranije bili deo Mreže. Želimo da proširimo krug solidarnosti i omogućimo svima koji žele da pomognu da to učine.')?></p>

        <p><?=$this->t('Verujemo da snagu Mreže čine ljudi koji su spremni da pomognu jedni drugima. Pozivamo vas da i ovoga puta budemo tu jedni za druge i zajedno pokažemo snagu solidarnosti.')?></p>

        <p class="baricLetterThanks"><?=$this->t('Hvala vam što ste deo Mreže solidarnosti.')?></p>

        <p class="baricLetterSignature"><?=$this->t('Tim Mreže solidarnosti')?></p>
        <img class="baricLetterMark" src="<?=FRONT_ASSET_URL?>/images/logoBlueMobile.svg" alt="" width="33" height="34">
    </article>
</section>
</div>
