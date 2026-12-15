<?php
require_once 'config/database.php';
require_once 'helpers.php';

requireLogin();
$pdo  = getDB();
$user = getCurrentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $bio          = trim($_POST['bio'] ?? '');
    $avatarUrl    = trim($_POST['avatar'] ?? '');
    $removeAvatar = isset($_POST['remove_avatar']);

    $upErr = null;
    $avatarUploaded = uploadImage('avatar_file', 'avatars', $upErr);

    if ($upErr) {
        $error = $upErr;
    } elseif (mb_strlen($bio) > 500) {
        $error = 'La bio ne doit pas dépasser 500 caractères.';
    } elseif ($avatarUrl && !filter_var($avatarUrl, FILTER_VALIDATE_URL)) {
        $error = 'L\'URL de l\'avatar n\'est pas valide.';
    } else {
        if ($removeAvatar)            $avatar = null;
        elseif ($avatarUploaded)      $avatar = $avatarUploaded;   // un fichier prime
        elseif ($avatarUrl !== '')    $avatar = $avatarUrl;        // sinon l'URL saisie
        else                          $avatar = $user['avatar'];   // sinon inchange

        $pdo->prepare("UPDATE users SET bio = ?, avatar = ? WHERE id = ?")
            ->execute([$bio ?: null, $avatar, $user['id']]);
        redirectWith('profile.php', 'success', 'Profil mis à jour.');
    }
}

$myArticles = [];
$stats = ['total'=>0, 'published'=>0, 'views'=>0];
if (isAuthor()) {
    $st = $pdo->prepare("SELECT id, title, status, views, updated_at FROM articles WHERE author_id = ? ORDER BY updated_at DESC LIMIT 10");
    $st->execute([$user['id']]);
    $myArticles = $st->fetchAll();
    $sq = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status='published') AS published, COALESCE(SUM(views),0) AS views FROM articles WHERE author_id = ?");
    $sq->execute([$user['id']]);
    $stats = $sq->fetch();
}

$roleLabel = match($user['role']) { 'admin'=>'Administrateur', 'author'=>'Auteur', default=>'Lecteur' };
$initial = mb_strtoupper(mb_substr($user['username'], 0, 1));
$avatarIsUrl = str_starts_with((string)$user['avatar'], 'http');

$pageTitle = $user['username'] . ' - ReadSpace';
$pageHead = <<<CSS
<style>
.profile-wrap { max-width:800px; margin:0 auto; padding:48px 24px 60px; }
.profile-head { display:flex; gap:24px; align-items:center; margin-bottom:32px; flex-wrap:wrap; }
.profile-avatar { width:80px; height:80px; border-radius:50%; background:var(--gold); display:flex; align-items:center; justify-content:center; color:var(--ink); font-family:'Syne',sans-serif; font-weight:700; font-size:2rem; flex-shrink:0; overflow:hidden; }
.profile-avatar img { width:100%; height:100%; object-fit:cover; }
.profile-name { font-family:'Playfair Display',serif; font-size:1.8rem; font-weight:800; }
.profile-role { display:inline-block; font-family:'Syne',sans-serif; font-size:0.62rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; padding:3px 10px; border-radius:100px; background:var(--cream); color:var(--gray); margin-top:6px; }
.profile-meta { color:var(--gray); font-size:0.85rem; margin-top:6px; }
.profile-card { background:var(--paper); border:1px solid var(--border); border-radius:8px; padding:28px; margin-bottom:24px; }
.profile-card h2 { font-family:'Syne',sans-serif; font-size:0.7rem; font-weight:700; letter-spacing:0.15em; text-transform:uppercase; color:var(--gray); margin-bottom:20px; }
.profile-card label { display:block; font-family:'Syne',sans-serif; font-size:0.7rem; font-weight:700; text-transform:uppercase; color:var(--gray); margin-bottom:8px; }
.profile-card input, .profile-card textarea { width:100%; border:1px solid var(--border); background:var(--cream); border-radius:4px; padding:12px; font-family:'Lora',serif; font-size:0.95rem; outline:none; margin-bottom:18px; resize:vertical; }
.profile-card textarea { min-height:100px; }
.profile-check { display:flex; align-items:center; gap:8px; margin-bottom:18px; font-family:'Syne',sans-serif; font-size:0.82rem; color:var(--gray); }
.profile-check input { width:auto; margin:0; }
.profile-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:24px; }
.pstat { background:var(--cream); border-radius:6px; padding:18px; text-align:center; }
.pstat-n { font-family:'Syne',sans-serif; font-size:1.6rem; font-weight:700; }
.pstat-l { font-size:0.75rem; color:var(--gray); margin-top:4px; }
.prow { display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid var(--border); font-size:0.9rem; }
.prow:last-child { border-bottom:none; }
.prow a { color:var(--ink); text-decoration:none; font-weight:500; }
.prow a:hover { color:var(--rust); }
.prow .st { font-family:'Syne',sans-serif; font-size:0.68rem; font-weight:700; text-transform:uppercase; color:var(--gray); }
.cta-author { background:var(--ink); color:var(--paper); border-radius:8px; padding:28px; text-align:center; }
.cta-author h2 { color:var(--paper); font-family:'Playfair Display',serif; font-size:1.3rem; text-transform:none; letter-spacing:0; margin-bottom:10px; }
.cta-author p { color:rgba(250,248,243,0.65); font-size:0.9rem; margin-bottom:18px; }
</style>
CSS;
include 'head.php';
include 'nav.php';
?>
<div class="profile-wrap">
    <?= flash() ?>
    <?php if ($error): ?><div class="alert alert-error" style="margin-bottom:20px;">❌ <?= h($error) ?></div><?php endif; ?>

    <div class="profile-head">
        <div class="profile-avatar"><?php if ($user['avatar']): ?><img src="<?= h($user['avatar']) ?>" alt=""><?php else: ?><?= $initial ?><?php endif; ?></div>
        <div>
            <div class="profile-name"><?= h($user['username']) ?></div>
            <span class="profile-role"><?= $roleLabel ?></span>
            <div class="profile-meta"><?= h($user['email']) ?> · membre depuis <?= datesFr($user['created_at']) ?></div>
        </div>
    </div>

    <?php if (isAuthor()): ?>
        <div class="profile-stats">
            <div class="pstat"><div class="pstat-n"><?= (int)$stats['total'] ?></div><div class="pstat-l">Articles</div></div>
            <div class="pstat"><div class="pstat-n"><?= (int)$stats['published'] ?></div><div class="pstat-l">Publiés</div></div>
            <div class="pstat"><div class="pstat-n"><?= number_format((int)$stats['views']) ?></div><div class="pstat-l">Vues</div></div>
        </div>
    <?php endif; ?>

    <div class="profile-card">
        <h2>Modifier mon profil</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <label>Photo de profil <span style="font-weight:400;text-transform:none;">(fichier, JPEG/PNG/WebP, max 3 Mo)</span></label>
            <input type="file" name="avatar_file" accept="image/*">
            <label>… ou une URL d'image</label>
            <input type="url" name="avatar" placeholder="https://..." value="<?= h($avatarIsUrl ? $user['avatar'] : '') ?>">
            <?php if ($user['avatar']): ?>
                <label class="profile-check"><input type="checkbox" name="remove_avatar"> Retirer ma photo de profil</label>
            <?php endif; ?>
            <label>Bio (500 caractères max)</label>
            <textarea name="bio" placeholder="Présentez-vous en quelques mots..."><?= h($user['bio'] ?? '') ?></textarea>
            <button type="submit" class="btn">Enregistrer</button>
        </form>
    </div>

    <?php if (isAuthor()): ?>
        <div class="profile-card">
            <h2>Mes articles récents</h2>
            <?php if (empty($myArticles)): ?>
                <p style="color:var(--gray);font-size:0.9rem;">Aucun article. <a href="author/write.php" style="color:var(--rust);">Rédigez le premier</a>.</p>
            <?php else: foreach ($myArticles as $a): ?>
                <div class="prow">
                    <a href="<?= $a['status']==='published' ? 'article.php?id='.$a['id'] : 'author/write.php?id='.$a['id'] ?>"><?= h($a['title']) ?></a>
                    <span class="st"><?= statusLabel($a['status']) ?></span>
                </div>
            <?php endforeach; endif; ?>
            <div style="margin-top:16px;"><a href="author/dashboard.php" style="color:var(--rust);font-family:'Syne',sans-serif;font-size:0.8rem;font-weight:700;">Voir tous mes articles →</a></div>
        </div>
    <?php else: ?>
        <div class="cta-author">
            <h2>Envie d'écrire ?</h2>
            <p>Devenez auteur et partagez vos idées avec la communauté ReadSpace.</p>
            <a href="become-author.php" class="btn-gold">Devenir auteur</a>
        </div>
    <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
