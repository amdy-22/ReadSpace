<?php
require_once '../config/database.php';
require_once '../helpers.php';
require_once '../services/MailService.php';

requireAdmin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $articleId = (int)($_POST['article_id'] ?? 0);

    $st = $pdo->prepare("SELECT a.*, u.email, u.username, u.id AS uid FROM articles a JOIN users u ON a.author_id=u.id WHERE a.id=? AND a.status='pending_review'");
    $st->execute([$articleId]);
    $art = $st->fetch();
    if (!$art) redirectWith('review.php', 'error', 'Article introuvable ou déjà traité.');

    if ($action === 'publish_article') {
        $note = trim(($art['moderation_note'] ?? '') . ' | Validé manuellement par un administrateur.');
        $pdo->prepare("UPDATE articles SET status='published', published_at=NOW(), moderation_note=?, updated_at=NOW() WHERE id=?")->execute([$note, $articleId]);
        MailService::sendArticleAccepted($art['email'], $art['username'], $art['title']);
        addNotification($pdo, $art['uid'], 'article_published', '🎉 Article publié !', "Votre article « {$art['title']} » a été validé et publié.", ['article_id'=>$articleId]);
        redirectWith('review.php', 'success', "« {$art['title']} » a été publié.");
    }
    if ($action === 'reject_article') {
        $reason = trim($_POST['reason'] ?? '');
        $note = 'Refusé par un administrateur.' . ($reason ? ' Motif : ' . $reason : '');
        $pdo->prepare("UPDATE articles SET status='rejected', moderation_note=?, updated_at=NOW() WHERE id=?")->execute([$note, $articleId]);
        MailService::sendArticleRejected($art['email'], $art['username'], $art['title'], $reason ?: 'Non conforme aux règles de la communauté.');
        addNotification($pdo, $art['uid'], 'article_rejected', '❌ Article refusé', "Votre article « {$art['title']} » a été refusé.", ['note'=>$note]);
        redirectWith('review.php', 'success', "« {$art['title']} » a été refusé.");
    }
    redirectWith('review.php', 'error', 'Action inconnue.');
}

$detailId = (int)($_GET['id'] ?? 0);
$detail = null;
if ($detailId) {
    $st = $pdo->prepare("SELECT a.*, u.username, c.name AS cat_name, c.color AS cat_color FROM articles a JOIN users u ON a.author_id=u.id LEFT JOIN categories c ON a.category_id=c.id WHERE a.id=? AND a.status='pending_review'");
    $st->execute([$detailId]);
    $detail = $st->fetch();
}

$pending = $pdo->query("SELECT a.*, u.username FROM articles a JOIN users u ON a.author_id=u.id WHERE a.status='pending_review' ORDER BY a.updated_at ASC")->fetchAll();

$pageTitle = 'Modération - ReadSpace';
include '../head.php';
?>
<nav>
    <a class="nav-logo" href="../index.php">Read<span>Space</span> <span class="nav-tag">MODÉRATION</span></a>
    <div class="nav-right">
        <a class="nav-bell" href="<?= BASE_URL ?>/notifications.php" aria-label="Notifications">
            <i class="fas fa-bell"></i>
            <?php $u = unreadCount(); if ($u > 0): ?><span class="nav-bell-badge"><?= $u > 9 ? '9+' : $u ?></span><?php endif; ?>
        </a>
        <a href="dashboard.php">Tableau de bord</a>
        <a href="../logout.php">Déconnexion</a>
    </div>
</nav>
<?= flash() ?>
<div class="admin-layout">
<?php if ($detail):
    $flags = json_decode($detail['moderation_flags'] ?? '[]', true) ?: [];
    $score = $detail['moderation_score'];
?>
    <a class="back-link" href="review.php">← Retour à la liste</a>
    <div class="page-title"><?= h($detail['title']) ?></div>
    <div class="page-sub">
        Par <?= h($detail['username']) ?>
        <?php if ($detail['cat_name']): ?> · <span style="color:<?= h($detail['cat_color']) ?>"><?= h($detail['cat_name']) ?></span><?php endif; ?>
        · soumis <?= timeAgo($detail['updated_at']) ?>
    </div>

    <div class="mod-meta" style="margin-top:20px;">
        <div class="mod-chip"><span class="l">Score IA</span>
            <?php if ($score !== null): ?><span class="score-pill" style="color:<?= $score >= 0.75 ? 'var(--green)' : 'var(--rust)' ?>"><?= round($score * 100) ?>/100</span>
            <?php else: ?><span style="color:var(--gray)">non disponible</span><?php endif; ?>
        </div>
        <div class="mod-chip"><span class="l">Temps de lecture</span><?= (int)$detail['read_time'] ?> min</div>
    </div>

    <?php if (!empty($flags)): ?>
    <div class="mod-flags"><strong>Signalements de la modération automatique :</strong>
        <ul><?php foreach ($flags as $f): ?><li><?= h((string)$f) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <div class="section-head">Contenu de l'article</div>
    <div class="art-content"><?= nl2br(h($detail['content'])) ?></div>

    <div class="review-actions">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="publish_article">
            <input type="hidden" name="article_id" value="<?= $detail['id'] ?>">
            <button type="submit" class="btn-approve">✅ Publier l'article</button>
        </form>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="reject_article">
            <input type="hidden" name="article_id" value="<?= $detail['id'] ?>">
            <textarea name="reason" placeholder="Motif du refus (transmis à l'auteur, optionnel)…"></textarea>
            <button type="submit" class="btn-reject">❌ Refuser l'article</button>
        </form>
    </div>
<?php else: ?>
    <div class="page-title">Modération des articles</div>
    <div class="page-sub">Articles en attente de vérification manuelle</div>
    <div class="section-head" style="margin-top:24px;">En attente (<?= count($pending) ?>)</div>
    <?php if (empty($pending)): ?>
        <div class="empty">✅ Aucun article en attente. Tout est à jour.</div>
    <?php else: foreach ($pending as $a):
        $score = $a['moderation_score'];
        $flags = json_decode($a['moderation_flags'] ?? '[]', true) ?: [];
    ?>
        <div class="request-card">
            <div>
                <div class="request-user"><?= h($a['title']) ?></div>
                <div class="request-email">Par <?= h($a['username']) ?> · soumis <?= timeAgo($a['updated_at']) ?>
                    <?php if ($score !== null): ?> · Score IA <span class="score-pill" style="color:<?= $score >= 0.75 ? 'var(--green)' : 'var(--rust)' ?>"><?= round($score * 100) ?>/100</span><?php endif; ?>
                </div>
                <div class="request-motivation"><?= h(excerpt($a['content'], 220)) ?></div>
                <?php if (!empty($flags)): ?><div class="request-date">⚠️ <?= h(implode(' · ', array_slice(array_map('strval', $flags), 0, 3))) ?></div><?php endif; ?>
            </div>
            <div class="request-actions">
                <a href="review.php?id=<?= $a['id'] ?>" class="btn-approve" style="text-align:center;text-decoration:none;">Examiner →</a>
            </div>
        </div>
    <?php endforeach; endif; ?>
<?php endif; ?>
</div>
<?php include '../footer.php'; ?>
</body>
</html>
