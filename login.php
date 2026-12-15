<?php
require_once 'config/database.php';
require_once 'helpers.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$pdo   = getDB();
// Purge occasionnelle des vieilles tentatives (1 chance sur 50)
if (random_int(1, 50) === 1) {
    $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)")->execute();
}
$ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$error = '';

// Echecs recents de cette IP (fenetre glissante de 15 min)
$att = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
$att->execute([$ip]);
$recentFails = (int)$att->fetchColumn();
$blocked = $recentFails >= 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if ($blocked) {
        $error = 'Trop de tentatives échouées. Réessayez dans une quinzaine de minutes.';
    } else {
        $login    = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        // Connexion par email OU nom d'utilisateur
        $st = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1");
        $st->execute([$login, $login]);
        $user = $st->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $pdo->prepare("DELETE FROM login_attempts WHERE ip = ?")->execute([$ip]); // reset
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;

            $dest = safeRedirect($_GET['redirect'] ?? '');
            if ($dest === null) {
                $dest = match ($user['role']) {
                    'admin'  => 'admin/dashboard.php',
                    'author' => 'author/dashboard.php',
                    default  => 'index.php',
                };
            }
            redirectWith($dest, 'success', 'Bienvenue, ' . $user['username'] . ' !');
        } else {
            $pdo->prepare("INSERT INTO login_attempts (ip) VALUES (?)")->execute([$ip]);
            $recentFails++;
            $blocked = $recentFails >= 5;
            $error = $blocked
                ? 'Trop de tentatives échouées. Réessayez dans une quinzaine de minutes.'
                : 'Identifiant ou mot de passe incorrect.';
        }
    }
}

$redirectQS = !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '';
$pageTitle = 'Connexion - ReadSpace';
$bodyClass = 'auth-body';
include 'head.php';
?>
<div class="card">
    <div class="logo">Read<span>Space</span></div>
    <div class="subtitle">Content de vous revoir</div>
    <?php if ($error): ?><div class="alert">❌ <?= h($error) ?></div><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <label>Email ou nom d'utilisateur</label>
        <input type="text" name="login" value="<?= h($_POST['login'] ?? '') ?>" required>
        <label>Mot de passe</label>
        <input type="password" name="password" required>
        <button type="submit" class="btn">Se connecter →</button>
    </form>
    <div class="links"><a href="forgot-password.php">Mot de passe oublié ?</a></div>
    <div class="links">Pas de compte ? <a href="register.php<?= $redirectQS ?>">S'inscrire</a></div>
    <div class="links"><a href="index.php">Aller à l'accueil</a></div>
</div>
</body>
</html>