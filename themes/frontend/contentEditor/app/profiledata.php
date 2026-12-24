<?php if(isset($block) && $isDonorLoggedIn && isset($block['donor']) && $block['donor']): ?>
    <div id="profileData">
        <h1><?=htmlentities($block['title'] ?? '')?></h1>
        <div id="profileDataInfo">
            <div id="profileDataForm">
                <form id="formProfileData" action="/donor/updateProfileData" method="POST">
                    <?=$this->formToken(); ?>
                    <div class="messagesContainer">

                    </div>
                    <div class="inputContainer">
                        <label for="name"><?=$this->t('Ime')?></label>
                        <input type="text" id="name" name="firstName" value="<?=$block['donor']->firstName?>">
                    </div>
                    <div class="inputContainer">
                        <label for="lastname"><?=$this->t('Prezime')?></label>
                        <input type="text" id="lastname" name="lastName" value="<?=$block['donor']->lastName?>">
                    </div>
                    <div class="inputContainer">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" disabled value="<?=$block['donor']->email?>">
                    </div>
                    <p></p>
                    <button id="formSubmit" type="submit" class="buttonPrimary centered"><?=$this->t('Sačuvaj')?></button>
                </form>
            </div>
            <div id="profileDataStats">
                <div class="left">
                    <h2><?=$this->t('Ukupno donirano')?></h2>
                    <div class="amount big"><?=$block['totalDonated']?> RSD</div>
                    <div class="amount small"><?=$block['totalDonatedEUR']?> EUR</div>
                </div>
                <div class="right">
                    <h2><?=$this->t('Ukupno transakcija')?></h2>
                    <div class="amount big"><?=$block['totalTransactions']?></div>
                </div>
            </div>

            <?php
            /*
             * Barič support application. Four states, driven by the values the view filter
             * supplies: canMarkAffectedByBarich (the donor has a realised donation), the
             * donor's own answer, and baricApproved.
             *
             * baricApproved is always false today: approval is recorded on the beneficiary
             * side (RegisteredPeriods::$isBaric), and a Beneficiary carries no link back to
             * a Donor, so nothing can tell this page the application was accepted. The
             * state is rendered here so it needs only that one value to light up.
             *
             * The "stići će ti obaveštenje na mejl" promise in the pending state is kept by
             * the operators: they email the donor by hand on approval. Nothing here sends it.
             */
            $baricApplied = !empty($block['donor']->affectedByBarich);
            $baricApproved = !empty($block['baricApproved']);
            ?>
            <?php if (empty($block['canMarkAffectedByBarich'])): ?>
                <div id="baricApply">
                    <span class="baricApplyStatus blocked"><?=$this->t('Prijava nije moguća')?></span>
                    <h2><?=$this->t('Još nemaš nijednu donaciju')?></h2>
                    <p><?=$this->t('Podrška za Barič trenutno je namenjena donatorima koji su do sada donirali kroz Mrežu, pa prijava preko tvog profila nije moguća. Ako misliš da je u pitanju greška, piši nam.')?></p>
                    <p><?=$this->t('Pomoć ipak postoji. Možeš da se obratiš <strong>Crvenom krstu</strong>, a pomoć za pogođene prikuplja i <strong>Vlada Srbije preko namenskog računa</strong>.')?></p>
                    <a href="<?=$this->localizeUrl('/kontakt')?>" title="<?=$this->t('Kontaktiraj nas')?>"><?=$this->t('Kontaktiraj nas')?></a>
                </div>
            <?php elseif ($baricApplied && $baricApproved): ?>
                <div id="baricApply">
                    <span class="baricApplyStatus active"><?=$this->t('Aktivno')?></span>
                    <h2><?=$this->t('Primaš podršku Mreže')?></h2>
                    <p><?=$this->t('Tvoja prijava je odobrena. Uplate ti stižu od donatora Mreže solidarnosti.')?></p>
                    <button type="button" class="baricApplyWithdraw" data-value="0"><?=$this->t('Povuci prijavu')?></button>
                </div>
            <?php elseif ($baricApplied): ?>
                <div id="baricApply">
                    <span class="baricApplyStatus pending"><?=$this->t('Prijava poslata')?></span>
                    <h2><?=$this->t('Tvoja prijava je primljena')?></h2>
                    <p><?=$this->t('Hvala što si nam se javio/la. Mreža sada treba da verifikuje tvoju prijavu. Kada je odobrimo, stići će ti obaveštenje na mejl.')?></p>
                    <button type="button" class="baricApplyWithdraw" data-value="0"><?=$this->t('Povuci prijavu')?></button>
                </div>
            <?php else: ?>
                <div id="baricApply">
                    <span class="baricApplyLabel"><?=$this->t('PODRŠKA ZA BARIČ')?></span>
                    <h2><?=$this->t('Da li te je pogodila eksplozija u Bariču?')?></h2>
                    <p><?=$this->t('Ako si donator Mreže iz Bariča ili okoline i pretrpeo/la si posledice eksplozije, prijavi se. Kada proverimo prijavu, uplate će ti stizati od donatora Mreže.')?></p>
                    <button type="button" id="baricApplyOpen" class="buttonPrimary" aria-haspopup="dialog" aria-controls="baricApplyDialog"><?=$this->t('Prijavi se za podršku')?></button>
                </div>

                <dialog id="baricApplyDialog" class="baricApplyDialog" aria-labelledby="baricApplyDialogTitle">
                    <h2 id="baricApplyDialogTitle"><?=$this->t('Potvrdi prijavu za podršku')?></h2>
                    <p><?=$this->t('Prijavljuješ se kao donator Mreže iz Bariča ili okoline koji je pretrpeo posledice eksplozije.')?></p>
                    <p><?=$this->t('Tim Mreže će proveriti prijavu. Kada je odobri, uplate će ti stizati od donatora Mreže. Prijavu možeš da povučeš kad god želiš.')?></p>
                    <div class="baricApplyDialogActions">
                        <button type="button" class="buttonPrimary baricApplyConfirm" data-value="1"><?=$this->t('Potvrdi prijavu')?></button>
                        <button type="button" class="buttonSecondary baricApplyCancel"><?=$this->t('Odustani')?></button>
                    </div>
                </dialog>
            <?php endif; ?>

            <div id="profileDataLinks">
                <p><?=$this->t('Pregled svih dosadašnjih kao i nove instrukcija možeš videti na stranici')?> <a href="<?=$this->localizeUrl('/instrukcije-za-uplatu')?>" title="<?=$this->t('Instrukcije za uplatu')?>"><?=$this->t('Instrukcije za uplatu')?></a>.</p>
                <a href="<?=$this->localizeUrl('/instrukcije-za-uplatu')?>" title="<?=$this->t('Instrukcije za uplatu')?>" class="buttonPrimary centered">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M11.4211 18.4706H4.47368C3.55241 18.4706 2.66886 18.0987 2.01742 17.4368C1.36598 16.775 1 15.8772 1 14.9412V5.52941C1 4.59335 1.36598 3.69563 2.01742 3.03374C2.66886 2.37185 3.55241 2 4.47368 2H18.3684C19.2897 2 20.1732 2.37185 20.8247 3.03374C21.4761 3.69563 21.8421 4.59335 21.8421 5.52941V10.8235M1 7.88235H21.8421M16.0526 18.4706H23M19.5263 22L23 18.4706L19.5263 14.9412M5.63737 13.7647H5.64316M10.2632 13.7647H12.5789" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <?=$this->t('Instrukcije za uplatu')?>
                </a>
            </div>

            <?php /* Donors get announcement mails unless they opted out; see Action\Donor\Newsletter. */ ?>
            <div id="newsletterSettings">
                <h2><?=$this->t('Newsletter')?></h2>
                <p class="newsletterStatus" role="status">
                    <span data-subscribed="1"<?=$block['newsletterSubscribed'] ? '' : ' hidden'?>><?=$this->t('Primaš naš newsletter: obaveštenja i pozive Mreže na mejl.')?></span>
                    <span data-subscribed="0"<?=$block['newsletterSubscribed'] ? ' hidden' : ''?>><?=$this->t('Ne primaš naš newsletter. Instrukcije za uplatu i linkovi za prijavu i dalje ti stižu na mejl.')?></span>
                </p>
                <div class="checkboxContainer">
                    <input type="checkbox" id="newsletterSubscribed" autocomplete="off"<?=$block['newsletterSubscribed'] ? ' checked' : ''?>>
                    <label for="newsletterSubscribed"><?=$this->t('Želim da primam newsletter')?></label>
                </div>
                <p class="profileActionError" role="alert" hidden><?=$this->t('Došlo je do greške. Pokušaj ponovo.')?></p>
            </div>
            <div id="deleteProfile">
                <h2><?=$this->t('Brisanje profila')?></h2>
                <p><?=$this->t('Trajno brišemo tvoje podatke i prijavljene donacije. Ovo ne može da se poništi.')?></p>
                <button type="button" id="deleteProfileOpen" class="buttonDanger" aria-haspopup="dialog" aria-controls="deleteProfileDialog"><?=$this->t('Obriši profil')?></button>
            </div>

            <dialog id="deleteProfileDialog" class="baricApplyDialog" aria-labelledby="deleteProfileDialogTitle">
                <h2 id="deleteProfileDialogTitle"><?=$this->t('Da li sigurno želiš da obrišeš profil?')?></h2>
                <p><?=$this->t('Tvoji podaci i prijavljene donacije biće trajno obrisani, i više nećeš videti svoje instrukcije za uplatu. Dosadašnje uplate ostaju u evidenciji bez tvog imena.')?></p>
                <p><?=$this->t('Ako imaš instrukciju koju još nisi platio/la, nemoj je više plaćati.')?></p>
                <p class="profileActionError" role="alert" hidden><?=$this->t('Došlo je do greške. Pokušaj ponovo.')?></p>
                <div class="baricApplyDialogActions">
                    <button type="button" id="deleteProfileCancel" class="buttonSecondary"><?=$this->t('Odustani')?></button>
                    <button type="button" id="deleteProfileConfirm" class="buttonDanger"><?=$this->t('Obriši profil')?></button>
                </div>
            </dialog>
        </div>
    </div>
    <script type="module" src="<?=FRONT_ASSET_URL?>/js/profileData.js?v=0.0.7"></script>
<?php endif; ?>
