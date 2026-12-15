<?php
require_once 'config/database.php';
require_once 'helpers.php';
require_once 'services/MailService.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$done = false; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } else {
        $pdo = getDB();
        $st = $pdo->prepare("SELECT id, username FROM users WHERE email = ? AND is_active = 1");
        $st->execute([$email]);
        $user = $st->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $hash  = hash('sha256', $token);
            $pdo->prepare("UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0")->execute([$user['id']]);
            $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?, DATE_ADD(NOW(), INTERVAL 1 HOUR))")->execute([$user['id'], $hash]);
            MailService::sendPasswordReset($email, $user['username'], BASE_URL . '/reset-password.php?token=' . $token);
        }
        $done = true; // meme message que le compte existe ou non (anti-enumeration)
    }
}
$pageTitle = 'Mot de passe oublié - ReadSpace';
$bodyClass = 'auth-body';
include 'head.php';
?>
<div class="card">
    <div class="logo">Read<span>Space</span></div>
    <div class="subtitle">Réinitialiser votre mot de passe</div>
    <?php if ($error): ?><div class="alert alert-error">❌ <?= h($error) ?></div><?php endif; ?>
    <?php if ($done): ?>
        <div class="alert alert-info">Si un compte existe avec cette adresse, un lien de réinitialisation vient d'être envoyé. Vérifiez votre boîte mail (et les spams).</div>
        <div class="links"><a href="login.php">← Retour à la connexion</a></div>
    <?php else: ?>
        <p>Entrez votre email. Nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <label>Adresse email</label>
            <input type="email" name="email" required>
            <button type="submit" class="btn">Envoyer le lien →</button>
        </form>
        <div class="links"><a href="login.php">← Retour à la connexion</a></div>
    <?php endif; ?>
</div>
</body>
</html>
