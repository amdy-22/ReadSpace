<?php
require_once 'config/database.php';
require_once 'helpers.php';
require_once 'services/MailService.php';

requireLogin();
$user = getCurrentUser();
$pdo  = getDB();

if (isAuthor()) { header('Location: author/dashboard.php'); exit; }

// Derniere demande eventuelle
$existing = $pdo->prepare("SELECT * FROM author_requests WHERE user_id = ? ORDER BY requested_at DESC LIMIT 1");
$existing->execute([$user['id']]);
$request = $existing->fetch();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$request || $request['status'] === 'rejected')) {
    verifyCsrf();
    $motivation = trim($_POST['motivation'] ?? '');
    if (strlen($motivation) < 30) {
        $error = 'Veuillez détailler votre motivation (minimum 30 caractères).';
    } else {
        $pdo->prepare("INSERT INTO author_requests (user_id, motivation) VALUES (?,?)")
            ->execute([$user['id'], $motivation]);
        MailService::sendAuthorRequestReceived($user['email'], $user['username']);
        $admin = $pdo->query("SELECT email FROM users WHERE role='admin' LIMIT 1")->fetch();
        if ($admin) MailService::sendAdminNewAuthorRequest($admin['email'], $user['username'], $user['id']);
        addNotification($pdo, $user['id'], 'author_request', 'Demande envoyée', 'Votre demande est en cours d\'examen.');
        redirectWith('become-author.php', 'success', 'Demande envoyée ! Vous serez notifié par email.');
    }
}

$pageTitle = 'Devenir auteur - ReadSpace';
$bodyClass = 'auth-body';
include 'head.php';
?>
<div class="card">
    <div class="logo">Read<span>Space</span></div>
    <div class="subtitle">Partagez vos idées avec la communauté</div>

    <?= flash() ?>
    <?php if ($error): ?><div class="alert alert-error">❌ <?= h($error) ?></div><?php endif; ?>

    <?php if ($request && $request['status'] === 'pending'): ?>
        <div class="alert alert-info">
            ⏳ <strong>Demande en cours d'examen.</strong><br>
            Envoyée le <?= datesFr($request['requested_at']) ?>. Vous serez notifié par email dès qu'elle sera traitée.
        </div>
    <?php elseif ($request && $request['status'] === 'rejected'): ?>
        <div class="alert alert-error">
            ❌ <strong>Demande précédente refusée.</strong>
            <?php if ($request['admin_note']): ?><br>Note : <?= h($request['admin_note']) ?><?php endif; ?>
            <br><small>Vous pouvez soumettre une nouvelle demande ci-dessous.</small>
        </div>
    <?php endif; ?>

    <?php if (!$request || $request['status'] === 'rejected'): ?>
        <h2>✍️ Devenir auteur</h2>
        <p>En tant qu'auteur, vous pourrez rédiger et publier des articles. Chaque article passe par notre système de modération avant publication.</p>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <label>Votre motivation</label>
            <textarea name="motivation" placeholder="Quels sujets souhaitez-vous aborder ? Quelle est votre expérience ?"><?= h($_POST['motivation'] ?? '') ?></textarea>
            <button type="submit" class="btn">Envoyer ma demande →</button>
        </form>
    <?php endif; ?>

    <div class="back"><a href="index.php">← Retour à l'accueil</a></div>
</div>
</body>
</html>
