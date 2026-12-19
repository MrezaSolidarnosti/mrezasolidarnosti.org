<?php // Pass $data on: Plates gives a layout only what is handed to it (see email.php).
$this->layout('emailTheme::emailCard', [
    'data' => $data,
    'headerColor' => '#262185',
    'headerLogo' => 'logoEmailNavy.png',
]) ?>
<?php
/**
 * "Help Barič" donation appeal: `php public/cli.php mailDonorsBaricDonate run`.
 * Inline styles only — mail clients drop <style> blocks.
 */
$siteUrl = $data['baseUrl'] ?? '';
// Login (then the donate page) for donors, registration for everyone else - see Mailer.
$donateUrl = $data['donateUrl'];
// The login page carries baric=1 through the magic link, so an eligible donor comes back
// with the Barič application already ticked (Frontend\Action\Donor\VerifyEmail).
$applyUrl = $siteUrl . '/logovanje?baric=1';
$letterUrl = $siteUrl . '/pismo-mreze-solidarnosti-za-baric';

$steps = [
    'Prijavi se na <a href="' . $siteUrl . '" target="_blank" style="color: #262185; font-weight: 700;">mrezasolidarnosti.org</a>, izaberi <b>„Doniraj za Barič“</b>, pa iznos i kategoriju donacije.',
    'Povezivaćemo te sa osobama kojima je pomoć potrebna.',
    'Pomoć šalješ direktno njima, bez posrednika i centralnog fonda.',
];
$groups = [
    '<b>Dosadašnji donatori Mreže.</b> Prijavljuju se sami, preko sajta, uz dokaz o šteti.',
    '<b>Školske zajednice:</b> nastavno i nenastavno osoblje, iz škola koje su u poslednje dve godine bile umrežene sa Mrežom. Prijavu za njih podnosi delegat škole.',
    '<b>Akademska zajednica:</b> nastavno i nenastavno osoblje, istraživači i studenti sa fakulteta koji su bili umreženi sa Mrežom. Prijavu i za njih podnose delegati.',
];
?>
<h1 style="margin: 8px 0 12px 0; text-align: center; font-size: 30px; line-height: 1.3; letter-spacing: 2px; color: #111111;">POMOZIMO BARIČU</h1>
<p style="margin: 0; text-align: center; font-size: 16px; color: #111111;">Eksplozija je pogodila i ljude iz naše Mreže.<br><b>Pomozi im direktno, od čoveka čoveku.</b></p>

<p style="margin: 28px 0 0 0; text-align: center;">
    <a href="<?=$donateUrl?>" target="_blank" style="display: inline-block; padding: 14px 46px; border-radius: 40px; background-color: #262185; color: #FFFFFF; font-size: 17px; font-weight: 700; text-decoration: none;">Želim da doniram</a>
</p>
<p style="margin: 12px 0 0 0; text-align: center; font-size: 13px; color: #505050;">Može svako, iz Srbije i iz dijaspore.</p>

<p style="margin: 36px 0 12px 0; text-align: center; font-size: 12px; font-weight: 700; letter-spacing: 2px; color: #111111;">KOME IDE POMOĆ</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-bottom: 1px solid #DDDDDD; font-size: 14px; line-height: 1.6; color: #111111;">
    <?php foreach ($groups as $group): ?>
    <tr>
        <td style="border-top: 1px solid #DDDDDD; padding: 12px 0;"><?=$group?></td>
    </tr>
    <?php endforeach; ?>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F2F2F2" style="margin: 36px 0 28px 0; background-color: #F2F2F2;">
    <tr>
        <td bgcolor="#F2F2F2" style="padding: 32px 36px; background-color: #F2F2F2;">
            <p style="margin: 0 0 18px 0; text-align: center; font-size: 12px; font-weight: 700; letter-spacing: 2px; color: #111111;">KAKO FUNKCIONIŠE</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6; color: #111111;">
                <?php foreach ($steps as $i => $step): ?>
                <tr>
                    <td valign="top" width="44" style="padding: 0 0 14px 0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td align="center" valign="middle" width="28" height="28" bgcolor="#262185" style="width: 28px; height: 28px; border-radius: 14px; background-color: #262185; color: #FFFFFF; font-size: 13px; line-height: 28px; font-weight: 700;"><?=$i + 1?></td>
                            </tr>
                        </table>
                    </td>
                    <td valign="top" style="padding: 3px 0 14px 0;"><?=$step?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            <p style="margin: 14px 0 0 0; text-align: center;">
                <a href="<?=$donateUrl?>" target="_blank" style="display: inline-block; padding: 12px 42px; border-radius: 40px; background-color: #262185; color: #FFFFFF; font-size: 16px; font-weight: 700; text-decoration: none;">Želim da doniram</a>
            </p>
        </td>
    </tr>
</table>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 32px 0; border: 1px solid #262185;">
    <tr>
        <td align="center" style="padding: 24px 48px 28px 48px;">
            <p style="margin: 0; font-size: 16px; line-height: 1.5; font-weight: 700; color: #111111;">Donator si Mreže, a kuća ti je oštećena u eksploziji u Bariču?</p>
            <p style="margin: 4px 0 20px 0; font-size: 14px; color: #505050;">Prijavi štetu i donatori Mreže će sada tebi poslati pomoć.</p>
            <a href="<?=$applyUrl?>" target="_blank" style="display: inline-block; padding: 9px 32px; border: 1px solid #262185; border-radius: 40px; background-color: #FFFFFF; color: #262185; font-size: 15px; font-weight: 700; text-decoration: none;">Prijavi se za pomoć</a>
        </td>
    </tr>
</table>

<p style="margin: 0 0 24px 0; padding: 0 24px; text-align: center; font-size: 14px; color: #505050;">Na kojim vrednostima počiva naša pomoć Bariču pročitaj u <a href="<?=$letterUrl?>" target="_blank" style="color: #262185; font-weight: 700;">pismu Mreže solidarnosti</a>.</p>

<p style="margin: 0 0 4px 0; text-align: center; color: #111111;"><b>Hvala što si uz nas.</b></p>
<p style="margin: 0 0 12px 0; text-align: center; color: #111111;">Tim Mreže solidarnosti</p>
