<?php
require_once 'config/database.php';
require_once 'helpers.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$pdo   = getDB();
$token = $_POST['token'] ?? $_GET['token'] ?? '';
$error = ''; $reset = null;

if ($token) {
    $st = $pdo->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > NOW() LIMIT 1");
    $st->execute([hash('sha256', $token)]);
    $reset = $st->fetch();
}
$valid = (bool)$reset;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    verifyCsrf();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    if (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($password, PASSWORD_BCRYPT), $reset['user_id']]);
        $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")->execute([$reset['id']]);
        redirectWith('login.php', 'success', 'Mot de passe réinitialisé. Vous pouvez vous connecter.');
    }
}
$pageTitle = 'Nouveau mot de passe - ReadSpace';
$bodyClass = 'auth-body';
include 'head.php';
?>
<div class="card">
    <div class="logo">Read<span>Space</span></div>
    <div class="subtitle">Choisir un nouveau mot de passe</div>
    <?php if (!$valid): ?>
        <div class="alert alert-error">❌ Ce lien est invalide ou a expiré.</div>
        <div class="links"><a href="forgot-password.php">Demander un nouveau lien</a></div>
    <?php else: ?>
        <?php if ($error): ?><div class="alert alert-error">❌ <?= h($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <label>Nouveau mot de passe</label>
            <input type="password" name="password" placeholder="Min. 8 caractères" required>
            <label>Confirmer</label>
            <input type="password" name="confirm" required>
            <button type="submit" class="btn">Réinitialiser →</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
