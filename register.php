<?php
require_once 'config/database.php';
require_once 'helpers.php';
require_once 'services/MailService.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm'] ?? '';
    $wantAuthor = isset($_POST['want_author']);
    $motivation = trim($_POST['motivation'] ?? '');

    if (!$username || !$email || !$password) {
        $error = 'Tous les champs sont requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif ($wantAuthor && strlen($motivation) < 30) {
        $error = 'Merci de détailler votre motivation (min. 30 caractères).';
    } else {
        $pdo = getDB();
        $st = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $st->execute([$email, $username]);
        if ($st->fetch()) {
            $error = 'Cet email ou nom d\'utilisateur est déjà utilisé.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?,?,?)")
                ->execute([$username, $email, $hash]);
            $userId = (int)$pdo->lastInsertId();

            MailService::sendWelcome($email, $username);

            if ($wantAuthor && $motivation) {
                $pdo->prepare("INSERT INTO author_requests (user_id, motivation) VALUES (?,?)")
                    ->execute([$userId, $motivation]);
                MailService::sendAuthorRequestReceived($email, $username);
                $admin = $pdo->query("SELECT email FROM users WHERE role='admin' LIMIT 1")->fetch();
                if ($admin) MailService::sendAdminNewAuthorRequest($admin['email'], $username, $userId);
                addNotification($pdo, $userId, 'author_request', 'Demande envoyée', 'Votre demande d\'auteur est en cours d\'examen.');
            }

            // Auto-login (session propre)
            $stmt2 = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt2->execute([$userId]);
            $newUser = $stmt2->fetch();
            unset($newUser['password']);
            session_regenerate_id(true);
            $_SESSION['user'] = $newUser;

            $dest = safeRedirect($_GET['redirect'] ?? '') ?? 'index.php';
            redirectWith($dest, 'success', 'Bienvenue sur ReadSpace ' . $username . ' !');
        }
    }
}

$pageTitle = 'Inscription - ReadSpace';
$bodyClass = 'auth-body';
$redirectQS = !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '';
include 'head.php';
?>
<div class="card">
    <div class="logo">Read<span>Space</span></div>
    <div class="subtitle">Créez votre compte lecteur</div>
    <?php if ($error): ?><div class="alert alert-error">❌ <?= h($error) ?></div><?php endif; ?>
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <label>Nom d'utilisateur</label>
        <input type="text" name="username" value="<?= h($_POST['username'] ?? '') ?>" placeholder="votre_pseudo" required>
        <label>Adresse email</label>
        <input type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" placeholder="vous@example.com" required>
        <label>Mot de passe</label>
        <input type="password" name="password" placeholder="Min. 8 caractères" required>
        <label>Confirmer le mot de passe</label>
        <input type="password" name="confirm" placeholder="Répétez le mot de passe" required>

        <div class="checkbox-row">
            <input type="checkbox" name="want_author" id="wantAuthor" <?= isset($_POST['want_author']) ? 'checked' : '' ?>>
            <label for="wantAuthor" class="checkbox-label" style="margin:0;text-transform:none;letter-spacing:0;font-size:0.9rem;font-weight:400;">
                Je souhaite devenir auteur
                <small>L'administrateur examinera votre demande et vous notifiera par email.</small>
            </label>
        </div>

        <div class="author-section" id="authorSection">
            <label>Motivation <span style="color:var(--gray)">(pourquoi souhaitez-vous écrire ?)</span></label>
            <textarea name="motivation" placeholder="Vos sujets d'intérêt, ce que vous souhaitez apporter..."><?= h($_POST['motivation'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn-submit">Créer mon compte →</button>
    </form>
    <div class="login-link">Déjà un compte ? <a href="login.php<?= $redirectQS ?>">Se connecter</a></div>
</div>
<script>
    const cb = document.getElementById('wantAuthor');
    const section = document.getElementById('authorSection');
    cb.addEventListener('change', () => section.classList.toggle('active', cb.checked));
    if (cb.checked) section.classList.add('active');
</script>
</body>
</html>
