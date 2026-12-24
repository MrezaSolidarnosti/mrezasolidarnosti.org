<?php // Footer line of announcement mails. Only Mailer's bulk mails set unsubscribeUrl, so
// login and payment-instruction mails, which share the layouts, never show it. ?>
<?php if (!empty($data['unsubscribeUrl'])): ?>
<p style="margin: 16px 0 0 0; text-align: center; font-size: 12px; line-height: 1.5; color: #505050;">
    Ne želiš više da dobijaš ovakva obaveštenja? <a href="<?=htmlspecialchars($data['unsubscribeUrl'], ENT_QUOTES)?>" target="_blank" style="color: #505050; text-decoration: underline;">Odjavi se</a>
</p>
<?php endif; ?>
