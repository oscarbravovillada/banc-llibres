<?php
// src/helpers/MailHelper.php
// Helper per a enviaments de correu del sistema

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

class MailHelper {

    /**
     * Envia l'email de reset de contrasenya.
     * Retorna true si s'ha enviat, false si hi ha hagut error.
     */
    public static function enviarResetPassword(string $emailDest, string $nomUsuari, string $resetUrl): bool {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USER;
            $mail->Password   = MAIL_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($emailDest, $nomUsuari);
            $mail->Subject = 'Restabliment de contrasenya — ' . APP_NAME;
            $mail->isHTML(true);
            $mail->Body    = self::htmlResetPassword($nomUsuari, $resetUrl);
            $mail->AltBody = self::textResetPassword($nomUsuari, $resetUrl);

            $mail->send();
            return true;
        } catch (MailException $e) {
            error_log('[MailHelper] Error enviant reset password: ' . $e->getMessage());
            return false;
        }
    }

    private static function htmlResetPassword(string $nom, string $url): string {
        $appName = APP_NAME;
        return <<<HTML
<!DOCTYPE html>
<html lang="ca">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:40px 0">
    <tr><td align="center">
      <table width="520" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08)">
        <!-- Capçalera -->
        <tr><td style="background:#0f1a3a;padding:28px 36px;text-align:center">
          <h1 style="color:#ffffff;margin:0;font-size:1.3rem;font-weight:600">{$appName}</h1>
          <p style="color:#94a3b8;margin:4px 0 0;font-size:.85rem">Restabliment de contrasenya</p>
        </td></tr>
        <!-- Cos -->
        <tr><td style="padding:36px">
          <p style="color:#1e2a3a;margin:0 0 16px">Hola, <strong>{$nom}</strong>,</p>
          <p style="color:#475569;line-height:1.6;margin:0 0 24px">
            Hem rebut una sol·licitud per restablir la contrasenya del teu compte a <strong>{$appName}</strong>.
            Fes clic al botó següent per crear una nova contrasenya:
          </p>
          <div style="text-align:center;margin:28px 0">
            <a href="{$url}" style="background:#1a4fa0;color:#ffffff;text-decoration:none;padding:13px 32px;border-radius:8px;font-weight:600;font-size:.95rem;display:inline-block">
              🔑 Restablir contrasenya
            </a>
          </div>
          <p style="color:#94a3b8;font-size:.82rem;line-height:1.5;margin:0 0 8px">
            L'enllaç és vàlid durant <strong>1 hora</strong>. Si no has sol·licitat el canvi de contrasenya, pots ignorar aquest missatge.
          </p>
          <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0">
          <p style="color:#94a3b8;font-size:.78rem;margin:0">
            Si el botó no funciona, copia i enganxa aquesta URL al navegador:<br>
            <a href="{$url}" style="color:#1a4fa0;word-break:break-all">{$url}</a>
          </p>
        </td></tr>
        <!-- Peu -->
        <tr><td style="background:#f8fafc;padding:16px 36px;text-align:center">
          <p style="color:#94a3b8;font-size:.75rem;margin:0">{$appName} · Missatge automàtic, no responguis</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
    }

    private static function textResetPassword(string $nom, string $url): string {
        $appName = APP_NAME;
        return "Hola, {$nom},\n\nHem rebut una sol·licitud per restablir la contrasenya del teu compte a {$appName}.\n\nAccedeix a l'enllaç següent per crear una nova contrasenya (vàlid 1 hora):\n{$url}\n\nSi no has sol·licitat aquest canvi, pots ignorar aquest missatge.\n\n{$appName}";
    }
}
