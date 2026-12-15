<?php
require_once '../config/database.php';
require_once '../helpers.php';

requireAuthor();
$user = getCurrentUser();
$pdo  = getDB();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $aid = (int)($_POST['article_id'] ?? 0);
        $pdo->prepare("DELETE FROM articles WHERE id = ? AND author_id = ?")->execute([$aid, $user['id']]);
        redirectWith('dashboard.php', 'success', 'Article supprimé.');
    }
    redirectWith('dashboard.php', 'error', 'Action inconnue.');
}

$q = $pdo->prepare("
    SELECT a.*, c.name AS cat_name, c.color AS cat_color
    FROM articles a LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.author_id = ?
    ORDER BY a.updated_at DESC
");
$q->execute([$user['id']]);
$myArticles = $q->fetchAll();

$sq = $pdo->prepare("
    SELECT COUNT(*) AS total,
           SUM(status='published') AS published,
           SUM(status='draft') AS drafts,
           SUM(status IN('rejected')) AS rejected,
           COALESCE(SUM(views),0) AS total_views
    FROM articles WHERE author_id = ?
");
$sq->execute([$user['id']]);
$s = $sq->fetch();

$pageTitle = 'Mes articles - ReadSpace';
include '../head.php';
?>
<nav>
    <a class="nav-logo" href="../index.php">Read<span>Space</span></a>
    <div class="nav-right">
        <a class="nav-bell" href="<?= BASE_URL ?>/notifications.php" aria-label="Notifications">
            <i class="fas fa-bell"></i>
            <?php $u = unreadCount(); if ($u > 0): ?><span class="nav-bell-badge"><?= $u > 9 ? '9+' : $u ?></span><?php endif; ?>
        </a>
        <a class="accent" href="write.php">+ Nouvel article</a>
        <a href="../index.php">Voir le site</a>
        <a href="../logout.php">Déconnexion</a>
    </div>
</nav>
<?= flash() ?>
<div class="layout">
    <div class="page-top">
        <div>
            <div class="page-title">Mes articles</div>
            <div class="page-sub">Bienvenue, <?= h($user['username']) ?></div>
        </div>
        <a href="write.php" class="btn-write"><i class="fas fa-feather-alt"></i> Rédiger un article</a>
    </div>

    <div class="stats-row">
        <div class="stat-card"><div class="stat-n"><?= (int)$s['total'] ?></div><div class="stat-l">Total</div></div>
        <div class="stat-card"><div class="stat-n green"><?= (int)$s['published'] ?></div><div class="stat-l">Publiés</div></div>
        <div class="stat-card"><div class="stat-n gold"><?= (int)$s['drafts'] ?></div><div class="stat-l">Brouillons</div></div>
        <div class="stat-card"><div class="stat-n red"><?= (int)$s['rejected'] ?></div><div class="stat-l">Refusés</div></div>
        <div class="stat-card"><div class="stat-n"><?= number_format((int)$s['total_views']) ?></div><div class="stat-l">Vues totales</div></div>
    </div>

    <div class="section-head">Tous mes articles (<?= count($myArticles) ?>)</div>

    <?php if (empty($myArticles)): ?>
        <div class="empty">
            <i class="fas fa-feather-alt"></i>
            <h3>Aucun article pour l'instant</h3>
            <p>Commencez à écrire dès maintenant !</p>
            <br><a href="write.php" class="btn-write"><i class="fas fa-plus"></i> Rédiger mon premier article</a>
        </div>
    <?php else: ?>
        <table>
            <thead><tr><th>Titre</th><th>Catégorie</th><th>Statut</th><th>Vues</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($myArticles as $a): ?>
                <tr>
                    <td>
                        <strong><?= h($a['title']) ?></strong>
                        <?php if ($a['status'] === 'rejected' && $a['moderation_note']): ?>
                            <div class="note-box"><?= h(mb_substr($a['moderation_note'], 0, 100)) ?>…</div>
                        <?php endif; ?>
                    </td>
                    <td><?php if ($a['cat_name']): ?><span class="cat-tag" style="background:<?= h($a['cat_color']) ?>;margin:0;"><?= h($a['cat_name']) ?></span><?php else: ?>—<?php endif; ?></td>
                    <td><span class="status-badge <?= statusClass($a['status']) ?>"><?= statusLabel($a['status']) ?></span></td>
                    <td><?= number_format($a['views']) ?></td>
                    <td style="color:var(--gray);font-size:0.8rem;white-space:nowrap;"><?= timeAgo($a['updated_at']) ?></td>
                    <td style="white-space:nowrap;">
                        <?php if ($a['status'] === 'published'): ?><a href="../article.php?id=<?= $a['id'] ?>" class="action-link">👁 Voir</a><?php endif; ?>
                        <a href="write.php?id=<?= $a['id'] ?>" class="action-link">✏️ Modifier</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer définitivement cet article ?');">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="article_id" value="<?= $a['id'] ?>">
                            <button type="submit" class="action-link" style="background:none;border:none;cursor:pointer;color:var(--rust);font-family:'Syne',sans-serif;font-weight:700;font-size:0.78rem;">🗑 Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php include '../footer.php'; ?>
</body>
</html>
