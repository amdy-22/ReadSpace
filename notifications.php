<?php
require_once 'config/database.php';
require_once 'helpers.php';

requireLogin();
$pdo = getDB();
$me  = getCurrentUser();

// 1) Recuperer les notifications (avec leur etat lu/non-lu actuel)
$q = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100");
$q->execute([$me['id']]);
$notifs = $q->fetchAll();

// 2) Puis tout marquer comme lu (la cloche se videra au prochain chargement)
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$me['id']]);

$pageTitle = 'Notifications - ReadSpace';
include 'head.php';
include 'nav.php';
?>
<div class="notif-wrap">
    <div class="notif-title">Notifications</div>

    <?php if (empty($notifs)): ?>
        <div class="empty"><i class="fas fa-bell-slash"></i><h3>Aucune notification</h3><p>Vous êtes à jour.</p></div>
    <?php else: foreach ($notifs as $n):
        $icon = match ($n['type']) {
            'author_request'    => 'fa-paper-plane',
            'author_approved'   => 'fa-circle-check',
            'article_published' => 'fa-circle-check',
            'article_review'    => 'fa-clock',
            'article_rejected'  => 'fa-circle-xmark',
            default             => 'fa-bell',
        };
        $data = $n['data'] ? json_decode($n['data'], true) : [];
        $link = !empty($data['article_id']) && $n['type'] === 'article_published'
            ? 'article.php?id=' . (int)$data['article_id'] : null;
        $tag = $link ? 'a' : 'div';
        $href = $link ? ' href="' . h($link) . '"' : '';
    ?>
        <<?= $tag ?><?= $href ?> class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
            <div class="notif-icon"><i class="fas <?= $icon ?>"></i></div>
            <div class="notif-main">
                <div class="notif-h"><?= h($n['title']) ?></div>
                <div class="notif-msg"><?= h($n['message']) ?></div>
                <div class="notif-when"><?= timeAgo($n['created_at']) ?></div>
            </div>
        </<?= $tag ?>>
    <?php endforeach; endif; ?>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
