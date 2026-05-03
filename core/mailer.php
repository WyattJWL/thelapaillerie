<?php
// ============================================================
// core/mailer.php — Envoi d'emails optimisé OVH (mail() natif)
// Headers MIME corrects pour éviter le spam
// ============================================================

require_once ROOT_PATH . '/config/app.php';

class Mailer
{
    /**
     * Envoie un email HTML via mail() avec headers OVH-optimisés.
     */
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody
    ): bool {
        $fromEmail = MAIL_FROM;
        $fromName  = MAIL_FROM_NAME;
        $messageId = '<' . uniqid('lapaillerie_', true) . '@thelapaillerie.fr>';

        // Corps texte brut (fallback anti-spam)
        $textBody = strip_tags(
            str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)
        );

        // Boundary pour multipart/alternative
        $boundary = '----=_Part_' . md5(uniqid('', true));

        // ------- HEADERS -------
        $headers  = 'MIME-Version: 1.0' . "\r\n";
        $headers .= 'Content-Type: multipart/alternative; boundary="' . $boundary . '"' . "\r\n";
        $headers .= 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $fromEmail . '>' . "\r\n";
        $headers .= 'Reply-To: ' . $fromEmail . "\r\n";
        $headers .= 'Return-Path: ' . $fromEmail . "\r\n";
        $headers .= 'Message-ID: ' . $messageId . "\r\n";
        $headers .= 'Date: ' . date('r') . "\r\n";
        $headers .= 'X-Mailer: PHP/' . PHP_VERSION . "\r\n";
        $headers .= 'X-Priority: 3' . "\r\n";
        $headers .= 'Importance: Normal' . "\r\n";

        // ------- CORPS MULTIPART -------
        $body  = '--' . $boundary . "\r\n";
        $body .= 'Content-Type: text/plain; charset=UTF-8' . "\r\n";
        $body .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $body .= quoted_printable_encode($textBody) . "\r\n\r\n";

        $body .= '--' . $boundary . "\r\n";
        $body .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
        $body .= 'Content-Transfer-Encoding: quoted-printable' . "\r\n\r\n";
        $body .= quoted_printable_encode($htmlBody) . "\r\n\r\n";

        $body .= '--' . $boundary . '--';

        // Encodage du sujet
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedTo      = '=?UTF-8?B?' . base64_encode($toName) . '?= <' . $toEmail . '>';

        // Paramètres supplémentaires OVH : force Return-Path via -f
        $params = '-f ' . escapeshellarg($fromEmail);

        return mail($encodedTo, $encodedSubject, $body, $headers, $params);
    }

    // ------------------------------------------------------------
    // Template : Email de bienvenue à l'inscription
    // ------------------------------------------------------------
    public static function sendWelcome(string $toEmail, string $username, string $verifyToken): bool
    {
        $verifyUrl = APP_DOMAIN . '/auth/verify-email?token=' . urlencode($verifyToken);
        $year      = date('Y');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bienvenue sur The Lapaillerie Family</title>
</head>
<body style="margin:0;padding:0;background:#f4f0eb;font-family:'Georgia',serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f0eb;padding:40px 0;">
    <tr><td align="center">
      <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
        <!-- Header -->
        <tr>
          <td style="background:#1a1a2e;padding:40px 48px;text-align:center;">
            <h1 style="margin:0;color:#e8d5b7;font-size:28px;font-weight:normal;letter-spacing:2px;">
              The Lapaillerie Family
            </h1>
          </td>
        </tr>
        <!-- Body -->
        <tr>
          <td style="padding:48px;color:#333333;">
            <p style="font-size:18px;margin:0 0 16px;">Bonjour <strong>{$username}</strong>,</p>
            <p style="font-size:15px;line-height:1.7;margin:0 0 24px;">
              Bienvenue sur le site familial <strong>The Lapaillerie</strong>.<br>
              Votre compte a bien été créé. Pour l'activer, veuillez confirmer votre adresse email en cliquant sur le bouton ci-dessous.
            </p>
            <table cellpadding="0" cellspacing="0" style="margin:32px auto;">
              <tr>
                <td style="background:#1a1a2e;border-radius:6px;padding:14px 32px;">
                  <a href="{$verifyUrl}"
                     style="color:#e8d5b7;font-size:15px;text-decoration:none;letter-spacing:1px;">
                    Confirmer mon adresse email
                  </a>
                </td>
              </tr>
            </table>
            <p style="font-size:13px;color:#888888;line-height:1.6;margin:24px 0 0;">
              Si vous n'êtes pas à l'origine de cette inscription, ignorez simplement cet email.<br>
              Ce lien expire dans 48h.
            </p>
          </td>
        </tr>
        <!-- Footer -->
        <tr>
          <td style="background:#f4f0eb;padding:24px 48px;text-align:center;border-top:1px solid #e0d9d0;">
            <p style="margin:0;font-size:12px;color:#999999;">
              &copy; {$year} The Lapaillerie Family &mdash; thelapaillerie.fr<br>
              Ce message est envoyé depuis une adresse sans surveillance.
            </p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

        return self::send($toEmail, $username, 'Bienvenue sur The Lapaillerie Family — Confirmez votre email', $html);
    }
}
