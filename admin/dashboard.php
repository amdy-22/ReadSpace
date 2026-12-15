<?php
require_once '../config/database.php';
require_once '../helpers.php';
require_once '../services/MailService.php';

requireAdmin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);

    $req = $pdo->prepare("SELECT ar.*, u.email, u.username, u.id AS uid FROM author_requests ar JOIN users u ON ar.user_id=u.id WHERE ar.id=?");
    $req->execute([$requestId]);
    $r = $req->fetch();

    if ($r && $action === 'approve_author') {
        $pdo->prepare("UPDATE users SET role='author' WHERE id=?")->execute([$r['uid']]);
        $pdo->prepare("UPDATE author_requests SET status='approved', reviewed_at=NOW(), reviewed_by=? WHERE id=?")->execute([$_SESSION['user']['id'], $requestId]);
        MailService::sendAuthorApproved($r['email'], $r['username']);
        addNotification($pdo, $r['uid'], 'author_approved', '✅ Demande approuvée', 'Vous êtes maintenant auteur sur ReadSpace.');
        redirectWith('dashboard.php', 'success', "{$r['username']} est maintenant auteur.");
    }
    if ($r && $action === 'reject_author') {
        $note = trim($_POST['note'] ?? '');
        $pdo->prepare("UPDATE author_requests SET status='rejected', admin_note=?, reviewed_at=NOW(), reviewed_by=? WHERE id=?")->execute([$note, $_SESSION['user']['id'], $requestId]);
        MailService::sendAuthorRejected($r['email'], $r['username'], $note);
        redirectWith('dashboard.php', 'success', "Demande de {$r['username']} refusée.");
    }
    redirectWith('dashboard.php', 'error', 'Action impossible.');
}

$pendingRequests = $pdo->query("
    SELECT ar.*, u.username, u.email, u.created_at AS user_since
    FROM author_requests ar JOIN users u ON ar.user_id=u.id
    WHERE ar.status='pending' ORDER BY ar.requested_at DESC
")->fetchAll();

$recentArticles = $pdo->query("
    SELECT a.*, u.username FROM articles a JOIN users u ON a.author_id=u.id
    ORDER BY a.updated_at DESC LIMIT 20
")->fetchAll();

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM users WHERE role='author') AS total_authors,
        (SELECT COUNT(*) FROM articles WHERE status='published') AS published,
        (SELECT COUNT(*) FROM articles WHERE status='pending_review') AS pending_articles,
        (SELECT COUNT(*) FROM author_requests WHERE status='pending') AS pending_requests
")->fetch();

$pageTitle = 'Admin - ReadSpace';
include '../head.php';
?>
<nav>
    <a class="nav-logo" href="../index.php">Read<span>Space</span> <span class="nav-tag">ADMIN</span></a>
    <div class="nav-right">
        <a class="nav-bell" href="<?= BASE_URL ?>/notifications.php" aria-label="Notifications">
            <i class="fas fa-bell"></i>
            <?php $u = unreadCount(); if ($u > 0): ?><span class="nav-bell-badge"><?= $u > 9 ? '9+' : $u ?></span><?php endif; ?>
        </a>
        <?php if ($stats['pending_articles'] > 0): ?><span class="nav-badge"><?= $stats['pending_articles'] ?> à modérer</span><?php endif; ?>
        <a class="accent" href="review.php">Modération</a>
        <a href="comments.php">Commentaires</a>
        <a href="../index.php">Voir le site</a>
        <a href="../logout.php">Déconnexion</a>
    </div>
</nav>
<?= flash() ?>
<div class="admin-layout">
    <div class="page-title">Tableau de bord</div>
    <div class="page-sub">Gestion des auteurs et des articles</div>

    <div class="stats-row" style="grid-template-columns:repeat(5,1fr);margin-top:24px;">
        <div class="stat-card"><div class="stat-n"><?= $stats['total_users'] ?></div><div class="stat-l">Utilisateurs</div></div>
        <div class="stat-card"><div class="stat-n gold"><?= $stats['total_authors'] ?></div><div class="stat-l">Auteurs</div></div>
        <div class="stat-card"><div class="stat-n green"><?= $stats['published'] ?></div><div class="stat-l">Publiés</div></div>
        <div class="stat-card"><div class="stat-n red"><?= $stats['pending_articles'] ?></div><div class="stat-l">À modérer</div></div>
        <div class="stat-card"><div class="stat-n red"><?= $stats['pending_requests'] ?></div><div class="stat-l">Demandes</div></div>
    </div>

    <div class="section-head">Demandes auteur en attente (<?= count($pendingRequests) ?>)</div>
    <?php if (empty($pendingRequests)): ?>
        <div class="empty">✅ Aucune demande en attente.</div>
    <?php else: foreach ($pendingRequests as $r): ?>
        <div class="request-card">
            <div>
                <div class="request-user">👤 <?= h($r['username']) ?></div>
                <div class="request-email"><?= h($r['email']) ?> · membre depuis <?= datesFr($r['user_since']) ?></div>
                <div class="request-motivation"><?= h($r['motivation']) ?></div>
                <div class="request-date">Envoyée le <?= datesFr($r['requested_at']) ?></div>
            </div>
            <div class="request-actions">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="approve_author">
                    <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                    <button type="submit" class="btn-approve">✅ Approuver</button>
                </form>
                <button class="btn-reject" onclick="openReject(<?= $r['id'] ?>)">❌ Refuser</button>
            </div>
        </div>
    <?php endforeach; endif; ?>

    <br>
    <div class="section-head">Articles récents (<?= count($recentArticles) ?>)</div>
    <?php if (empty($recentArticles)): ?>
        <div class="empty">Aucun article.</div>
    <?php else: ?>
        <table>
            <thead><tr><th>Titre</th><th>Auteur</th><th>Statut</th><th>Score IA</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($recentArticles as $art): ?>
                <tr>
                    <td><strong><?= h($art['title']) ?></strong></td>
                    <td><?= h($art['username']) ?></td>
                    <td><span class="status-badge <?= statusClass($art['status']) ?>"><?= statusLabel($art['status']) ?></span></td>
                    <td>
                        <?php if ($art['moderation_score'] !== null): ?>
                            <span class="score-pill" style="color:<?= $art['moderation_score'] >= 0.75 ? 'var(--green)' : 'var(--rust)' ?>"><?= round($art['moderation_score'] * 100) ?>/100</span>
                        <?php else: ?><span style="color:var(--gray)">—</span><?php endif; ?>
                    </td>
                    <td style="color:var(--gray);font-size:0.82rem;"><?= date('d/m/Y H:i', strtotime($art['updated_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="modal" id="rejectModal">
    <div class="modal-card">
        <div class="modal-title">Refuser la demande</div>
        <p style="color:var(--gray);font-size:0.9rem;margin-bottom:16px;">Motif du refus (optionnel), transmis à l'utilisateur.</p>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="reject_author">
            <input type="hidden" name="request_id" id="rejectRequestId" value="">
            <textarea name="note" placeholder="Raison du refus…"></textarea>
            <div class="modal-actions">
                <button type="submit" class="btn-reject" style="flex:1">Confirmer le refus</button>
                <button type="button" onclick="closeReject()" class="btn-draft" style="flex:1">Annuler</button>
            </div>
        </form>
    </div>
</div>
<?php include '../footer.php'; ?>
<script>
    function openReject(id){ document.getElementById('rejectRequestId').value=id; document.getElementById('rejectModal').classList.add('active'); }
    function closeReject(){ document.getElementById('rejectModal').classList.remove('active'); }
    document.getElementById('rejectModal').addEventListener('click', function(e){ if(e.target===this) closeReject(); });
</script>
</body>
</html>
