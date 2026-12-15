<?php
require_once '../config/database.php';
require_once '../helpers.php';
requireAdmin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $cid = (int)($_POST['comment_id'] ?? 0);
    if ($action === 'hide')   { $pdo->prepare("UPDATE comments SET is_approved=0 WHERE id=?")->execute([$cid]); redirectWith('comments.php','success','Commentaire masqué.'); }
    if ($action === 'show')   { $pdo->prepare("UPDATE comments SET is_approved=1 WHERE id=?")->execute([$cid]); redirectWith('comments.php','success','Commentaire réaffiché.'); }
    if ($action === 'delete') { $pdo->prepare("DELETE FROM comments WHERE id=?")->execute([$cid]); redirectWith('comments.php','success','Commentaire supprimé.'); }
    redirectWith('comments.php','error','Action inconnue.');
}

$comments = $pdo->query("
    SELECT c.*, u.username, a.title AS article_title
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN articles a ON c.article_id = a.id
    ORDER BY c.created_at DESC LIMIT 200
")->fetchAll();

$pageTitle = 'Commentaires - ReadSpace';
include '../head.php';
?>
<nav>
    <a class="nav-logo" href="../index.php">Read<span>Space</span> <span class="nav-tag">COMMENTAIRES</span></a>
    <div class="nav-right">
        <a class="nav-bell" href="../notifications.php" aria-label="Notifications"><i class="fas fa-bell"></i><?php $u = unreadCount(); if ($u > 0): ?><span class="nav-bell-badge"><?= $u > 9 ? '9+' : $u ?></span><?php endif; ?></a>
        <a href="dashboard.php">Tableau de bord</a>
        <a href="../logout.php">Déconnexion</a>
    </div>
</nav>
<?= flash() ?>
<div class="admin-layout">
    <div class="page-title">Modération des commentaires</div>
    <div class="page-sub">Masquer, réafficher ou supprimer un commentaire</div>
    <div class="section-head" style="margin-top:24px;">Tous les commentaires (<?= count($comments) ?>)</div>

    <?php if (empty($comments)): ?>
        <div class="empty">Aucun commentaire.</div>
    <?php else: foreach ($comments as $c): ?>
        <div class="request-card">
            <div>
                <div class="request-user"><?= h($c['username']) ?> <span style="color:var(--gray);font-weight:400;font-size:0.82rem;">sur « <a href="../article.php?id=<?= $c['article_id'] ?>" style="color:var(--gray);"><?= h($c['article_title']) ?></a> »</span></div>
                <div class="request-motivation" style="<?= $c['is_approved'] ? '' : 'opacity:.5;' ?>"><?= nl2br(h($c['content'])) ?></div>
                <div class="request-date"><?= timeAgo($c['created_at']) ?> · <?= $c['is_approved'] ? 'Visible' : 'Masqué' ?></div>
            </div>
            <div class="request-actions">
                <?php if ($c['is_approved']): ?>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="hide"><input type="hidden" name="comment_id" value="<?= $c['id'] ?>"><button class="btn-reject" style="width:100%;">Masquer</button></form>
                <?php else: ?>
                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="show"><input type="hidden" name="comment_id" value="<?= $c['id'] ?>"><button class="btn-approve" style="width:100%;">Réafficher</button></form>
                <?php endif; ?>
                <form method="POST" onsubmit="return confirm('Supprimer définitivement ce commentaire ?');"><input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="comment_id" value="<?= $c['id'] ?>"><button class="btn-reject" style="width:100%;">Supprimer</button></form>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>
<?php include '../footer.php'; ?>
</body>
</html>
