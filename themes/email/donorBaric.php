<?php // Pass $data on: Plates gives a layout only what is handed to it (see email.php).
$this->layout('emailTheme::emailCard', ['data' => $data]) ?>
<?php
/**
 * Barič appeal to every donor: `php public/cli.php mailDonorsBaric run`.
 * Inline styles only — mail clients drop <style> blocks.
 */
?>
<h1 style="margin: 0 0 8px 0; text-align: center; font-size: 28px; letter-spacing: 2px; color: #111111;">SOLIDARNOST ZA BARIČ</h1>
<p style="margin: 0 0 28px 0; text-align: center; font-size: 15px; color: #505050;">Poziv za donatore pogođene <b style="color: #111111;">nesrećom u Bariču</b></p>

<p>Dragi donatori,</p>

<p>Nakon tragičnog događaja u Bariču, želimo da pružimo podršku najpre onima koji su do sada svojom solidarnošću i nesebičnom podrškom pomagali drugima posredstvom Mreže solidarnosti.</p>

<p><b>Pozivamo sve naše dosadašnje donatore iz Bariča i okoline koji su pretrpeli posledice ove tragedije da isprate sledeće korake:</b></p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F2F2F2" style="margin: 24px 0; background-color: #F2F2F2;">
    <tr>
        <td bgcolor="#F2F2F2" style="padding: 32px 36px; background-color: #F2F2F2;">
            <p style="margin: 0 0 18px 0; text-align: center; font-size: 12px; font-weight: 700; letter-spacing: 2px;">AKO STE POGOĐENI</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="font-size: 14px; line-height: 1.6;">
                <tr>
                    <td valign="top" width="28" style="padding: 0 0 12px 0; font-weight: 700;">1.</td>
                    <td valign="top" style="padding: 0 0 12px 0;">Otvorite <a href="https://mrezasolidarnosti.org/" target="_blank" style="color: #111111; font-weight: 700;">mrezasolidarnosti.org</a> i kliknite na dugme <b>„Prijavi se za podršku“</b>.</td>
                </tr>
                <tr>
                    <td valign="top" width="28" style="padding: 0 0 12px 0; font-weight: 700;">2.</td>
                    <td valign="top" style="padding: 0 0 12px 0;">Ulogujte se na svoj profil i potvrdite prijavu. Sajt će vas voditi korak po korak.</td>
                </tr>
                <tr>
                    <td valign="top" width="28" style="padding: 0; font-weight: 700;">3.</td>
                    <td valign="top" style="padding: 0;">Kada naš tim proveri vašu prijavu, počeće da vam stižu uplate od naše mreže donatora.</td>
                </tr>
            </table>
            <p style="margin: 28px 0 0 0; text-align: center;">
                <a href="https://mrezasolidarnosti.org/" target="_blank" style="display: inline-block; padding: 18px 40px; border-radius: 40px; background-color: #262185; color: #FFFFFF; font-size: 17px; font-weight: 700; text-decoration: none;">Prijavi se za podršku</a>
            </p>
        </td>
    </tr>
</table>

<p>Zajednica koju smo zajedno izgradili počiva na međusobnoj brizi, poverenju i solidarnosti.</p>

<p><b>Vi ste bili tu kada je drugima bila potrebna pomoć. Sada želimo da mi budemo tu za vas.</b></p>

<p style="margin-bottom: 0;">Tim Mreže solidarnosti</p>
