<?php
// ============================================
// services/MailService.php - emails (PHPMailer)
// ============================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

class MailService {

    private static function esc($v): string {
        return htmlspecialchars((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function getMailer(): PHPMailer {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = defined('SMTP_USER') ? SMTP_USER : '';
        $mail->Password   = defined('SMTP_PASS') ? SMTP_PASS : '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = defined('SMTP_PORT') ? SMTP_PORT : 587;
        $mail->Timeout    = 30;
        $mail->SMTPDebug  = SMTP::DEBUG_OFF;
        $mail->CharSet    = 'UTF-8';
        $mail->Encoding   = 'base64';
        // From aligne sur le compte authentifie (exige par Gmail)
        $mail->setFrom($mail->Username, defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'ReadSpace');
        return $mail;
    }

    public static function send($to, $subject, $htmlBody): bool {
        $mail = null;
        try {
            $mail = self::getMailer();
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody);
            return $mail->send();
        } catch (\Throwable $e) {
            error_log('MailService: ' . ($mail instanceof PHPMailer ? $mail->ErrorInfo : $e->getMessage()));
            return false;
        }
    }

    private static function layout(string $inner): string {
        return "<!DOCTYPE html><html><head><meta charset='utf-8'></head>
        <body style='font-family:Georgia,serif;background:#f5f3ee;padding:20px;'>
          <div style='max-width:600px;margin:0 auto;background:#fff;padding:30px;border-radius:10px;'>
            {$inner}
            <p style='margin-top:24px;'>Cordialement,<br><strong>L'équipe ReadSpace</strong></p>
          </div>
        </body></html>";
    }

    // --- Utilisateurs ---
    public static function sendWelcome($email, $username): bool {
        $u = self::esc($username);
        return self::send($email, "Bienvenue sur ReadSpace - {$u}", self::layout(
            "<h1 style='color:#1a1209;'>Bienvenue sur ReadSpace !</h1>
             <p>Bonjour <strong>{$u}</strong>,</p>
             <p>Nous sommes ravis de vous accueillir dans la communauté ReadSpace.</p>"));
    }

    public static function sendPasswordReset($to, $username, $resetLink): bool {
        $u = self::esc($username); $l = self::esc($resetLink);
        return self::send($to, "Réinitialisation du mot de passe - ReadSpace", self::layout(
            "<h2>Réinitialisation du mot de passe</h2><p>Bonjour {$u},</p>
             <p>Cliquez sur le lien ci-dessous :</p><p><a href='{$l}'>{$l}</a></p>
             <p>Ce lien expirera dans 1 heure.</p>"));
    }

    // --- Articles ---
    public static function sendArticleRejected($to, $username, $articleTitle, $reason): bool {
        $u = self::esc($username); $t = self::esc($articleTitle); $r = self::esc($reason);
        return self::send($to, "Article refusé : {$t}", self::layout(
            "<h2 style='color:#d9534f;'>Bonjour {$u},</h2>
             <p>Votre article <strong>« {$t} »</strong> a été refusé.</p>
             <p><strong>Raison :</strong> {$r}</p>"));
    }

    public static function sendArticleAccepted($to, $username, $articleTitle): bool {
        $u = self::esc($username); $t = self::esc($articleTitle);
        return self::send($to, "Article accepté - Félicitations !", self::layout(
            "<h2 style='color:#28a745;'>Félicitations {$u} !</h2>
             <p>Votre article <strong>« {$t} »</strong> a été accepté et publié sur ReadSpace.</p>"));
    }
    public static function sendArticleApproved($to, $username, $articleTitle): bool {
        return self::sendArticleAccepted($to, $username, $articleTitle);
    }

    // --- Demandes d'auteur ---
    public static function sendAuthorRequestReceived($to, $username): bool {
        $u = self::esc($username);
        return self::send($to, "Demande d'auteur reçue - ReadSpace", self::layout(
            "<h2>Bonjour {$u},</h2>
             <p>Nous avons bien reçu votre demande pour devenir auteur.</p>
             <p>Elle est en cours d'examen. Vous serez notifié par email dès qu'elle sera traitée.</p>"));
    }

    public static function sendAdminNewAuthorRequest($email, $username, $userId): bool {
        $u = self::esc($username); $id = (int)$userId;
        return self::send($email, "Nouvelle demande d'auteur - ReadSpace", self::layout(
            "<h2>📝 Nouvelle demande d'auteur</h2>
             <p><strong>Utilisateur :</strong> {$u}<br><strong>ID :</strong> {$id}</p>"));
    }

    public static function sendAuthorRequestStatus($to, $username, $status, $message = ''): bool {
        $u = self::esc($username);
        $txt   = $status === 'approved' ? 'acceptée' : 'refusée';
        $color = $status === 'approved' ? '#28a745' : '#d9534f';
        $extra = $message ? "<p><strong>Message :</strong> " . self::esc($message) . "</p>" : '';
        return self::send($to, "Votre demande d'auteur - ReadSpace", self::layout(
            "<h2 style='color:{$color};'>Bonjour {$u},</h2>
             <p>Votre demande pour devenir auteur a été <strong>{$txt}</strong>.</p>{$extra}"));
    }
    public static function sendAuthorApproved($to, $username, $message = ''): bool {
        return self::sendAuthorRequestStatus($to, $username, 'approved', $message);
    }
    public static function sendAuthorRejected($to, $username, $message = ''): bool {
        return self::sendAuthorRequestStatus($to, $username, 'rejected', $message);
    }
}
