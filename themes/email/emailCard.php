<?php
/**
 * Card layout: grey page, centred 600px white card, blue header band with the centred logo,
 * footer with the site link. The alternative to email.php for announcement-style mails.
 *
 * Tables, not divs: Outlook's Word renderer ignores max-width and margin:auto, so a centred
 * fixed-width card only holds there as a table. Inline styles only (clients drop <style>).
 *
 * No sign-off here, unlike email.php — the body signs itself. Same $data contract as
 * email.php: the child passes ['data' => $data] and baseUrl must be absolute (see the
 * comment there on why FRONT_ASSET_URL cannot be used and why the logo is a JPG).
 *
 * Optional: headerColor and headerLogo. Change them together - the logo image has the band
 * colour baked in.
 */
$baseUrl = $data['baseUrl'] ?? '';
$headerColor = $headerColor ?? '#2700EC';
$headerLogo = $headerLogo ?? 'logoEmail.jpg';
?>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html charset=UTF-8" />

    <title>Mreža solidarnosti</title>
</head>
<body style="margin: 0; padding: 0; background: #F3F3F7;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #F3F3F7;">
    <tr>
        <td align="center" style="padding: 24px 12px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background: #FFFFFF; font-family: Arial, Helvetica, sans-serif; font-size: 14px; line-height: 1.6; color: #222222;">
                <tr>
                    <td align="center" bgcolor="<?=$headerColor?>" style="background: <?=$headerColor?>; padding: 28px 20px;">
                        <img src="<?=$baseUrl?>/assets/frontend/images/<?=$headerLogo?>" alt="Mreža solidarnosti" width="200" style="width: 200px; display: block; border: 0;">
                    </td>
                </tr>
                <tr>
                    <td style="padding: 32px 36px;">
                        <?=$this->section('content')?>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="border-top: 1px solid #E5E5EA; padding: 20px; font-size: 12px;">
                        <a href="https://mrezasolidarnosti.org" target="_blank" style="color: #505050;">mrezasolidarnosti.org</a>
                        <?php // PNG rendered from logoIcon.svg at 3x (96px shown at 32): mail clients drop SVG. ?>
                        <img src="<?=$baseUrl?>/assets/frontend/images/logoIconEmail.png" alt="" width="32" height="32" style="width: 32px; height: 32px; display: block; margin: 16px auto 0 auto; border: 0;">
                        <?php $this->insert('emailTheme::unsubscribe', ['data' => $data]) ?>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
