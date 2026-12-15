<?php
// nav.php - barre de navigation publique. Requiert config/database.php charge avant.
$rs_base = defined('BASE_URL') ? BASE_URL : '';
$rs_user = function_exists('getCurrentUser') ? getCurrentUser() : null;
$rs_unread = 0;
if ($rs_user && function_exists('getDB')) {
    try {
        $qn = getDB()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $qn->execute([$rs_user['id']]);
        $rs_unread = (int)$qn->fetchColumn();
    } catch (\Throwable $e) { $rs_unread = 0; }
}
$rs_navCats = [];
if (function_exists('getDB')) {
    try { $rs_navCats = getDB()->query("SELECT name, slug FROM categories ORDER BY name LIMIT 3")->fetchAll(); }
    catch (\Throwable $e) { $rs_navCats = []; }
}
?>
<nav>
    <a class="nav-logo" href="<?= $rs_base ?>/index.php">Read<span>Space</span></a>
    <ul class="nav-links">;
                <li class="nav-keep"><form class="nav-search" method="GET" action="<?= $rs_base ?>/search.php"><input type="text" name="q" placeholder="Rechercher..."></form></li>
        <li class="nav-keep"><a href="<?= $rs_base ?>/index.php#articles">Articles</a></li>
        <?php foreach ($rs_navCats as $c): ?>
            <li><a href="<?= $rs_base ?>/category.php?slug=<?= urlencode($c['slug']) ?>"><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></a></li>
        <?php endforeach; ?>
        <?php if ($rs_user): ?>
            <li class="nav-keep"><a class="nav-bell" href="<?= $rs_base ?>/notifications.php" aria-label="Notifications">
                <i class="fas fa-bell"></i>
                <?php if ($rs_unread > 0): ?><span class="nav-bell-badge"><?= $rs_unread > 9 ? '9+' : $rs_unread ?></span><?php endif; ?>
            </a></li>
            <?php if (isAdmin()): ?>
                <li><a href="<?= $rs_base ?>/admin/dashboard.php">Tableau de bord</a></li>
            <?php elseif (isAuthor()): ?>
                <li><a href="<?= $rs_base ?>/author/dashboard.php">✍️ Écrire</a></li>
            <?php else: ?>
                <li><a href="<?= $rs_base ?>/become-author.php">Devenir auteur</a></li>
            <?php endif; ?>
            <li class="nav-keep"><a href="<?= $rs_base ?>/profile.php"><?= htmlspecialchars($rs_user['username'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <li><a href="<?= $rs_base ?>/logout.php">Déconnexion</a></li>
        <?php else: ?>
            <li><a href="<?= $rs_base ?>/login.php">Connexion</a></li>
            <li class="nav-keep"><a href="<?= $rs_base ?>/register.php" class="nav-cta">S'inscrire</a></li>
        <?php endif; ?>
    </ul>
</nav>
