<?php $this->layout('layout::standard') ?>
<?php // Rendered by Frontend\Action\Unsubscribe; state is confirm, done or invalid. ?>
<div id="confirmMagicLink" class="textHero lowGapForm">
<?php if ($data['state'] === 'confirm'): ?>
    <h1><?=$this->t('Odjava sa liste')?></h1>
    <p><?=$this->t('Da li želiš da prestanemo da šaljemo obaveštenja i pozive na ovu adresu?')?></p>
    <p><b><?=$this->e($data['email'])?></b></p>
    <?php // Plain path, not localizeUrl(): see donor/confirmMagicLink.php. ?>
    <form method="post" action="<?=\Solidarity\EmailList\Service\UnsubscribeLink::PATH?>">
        <input type="hidden" name="token" value="<?=$this->e($data['token'])?>">
        <button type="submit" class="buttonPrimary centered"><?=$this->t('Odjavi me')?></button>
    </form>
<?php elseif ($data['state'] === 'done'): ?>
    <h1><?=$this->t('Uspešno si odjavljen/a')?></h1>
    <p><?=$this->t('Na ovu adresu više nećemo slati obaveštenja i pozive:')?> <b><?=$this->e($data['email'])?></b></p>
    <p><?=$this->t('Ako imaš nalog, i dalje ćeš dobijati linkove za prijavu i instrukcije za uplatu.')?></p>
<?php else: ?>
    <h1><?=$this->t('Ovaj link za odjavu nije validan.')?></h1>
    <p><?=$this->t('Proveri da li si otvorio/la ceo link iz mejla.')?></p>
<?php endif; ?>
</div>
