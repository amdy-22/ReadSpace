<?php
require_once 'config/database.php';
require_once 'helpers.php';

$pdo = getDB();

$perPage = 12;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$total = (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE status='published'")->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("
    SELECT a.*, u.username, u.avatar, c.name AS cat_name, c.color AS cat_color, c.slug AS cat_slug,
        (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) AS like_count,
        (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) AS comment_count
    FROM articles a
    JOIN users u ON a.author_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'published'
    ORDER BY a.published_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$articles = $stmt->fetchAll();

if ($page === 1) {
    $featured  = $articles[0] ?? null;
    $secondary = array_slice($articles, 1, 2);
    $rest      = array_slice($articles, 3);
} else {
    $featured = null; $secondary = []; $rest = $articles;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM articles WHERE status='published') AS total_articles,
        (SELECT COUNT(*) FROM users WHERE role IN ('author','admin')) AS total_authors,
        (SELECT COALESCE(SUM(views),0) FROM articles WHERE status='published') AS total_views
")->fetch();

$pageTitle = 'ReadSpace - Lire. Écrire. Partager.';
include 'head.php';
include 'nav.php';
?>
<?= flash() ?>

<div class="ticker">
    <div class="ticker-inner">
        <?php if (!empty($articles)): foreach (array_merge($articles, $articles) as $a): ?>
            <span class="ticker-item">✦ <?= h($a['title']) ?></span>
        <?php endforeach; else: ?>
            <span class="ticker-item">✦ Bienvenue sur ReadSpace</span>
            <span class="ticker-item">✦ Lisez, écrivez, partagez</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($featured): ?>
<section class="hero-section">
    <div class="section-rule"><span class="section-rule-label">À la une</span><hr></div>
    <div class="featured-grid">
        <div class="featured-main">
            <a href="article.php?id=<?= $featured['id'] ?>">
                <?php if ($featured['cover_image']): ?><img src="<?= h($featured['cover_image']) ?>" alt="<?= h($featured['title']) ?>" class="featured-img"><?php else: ?><div class="featured-img-placeholder"><i class="fas fa-book-open"></i></div><?php endif; ?>
                <?php if ($featured['cat_name']): ?><span class="cat-tag" style="background:<?= h($featured['cat_color']) ?>"><?= h($featured['cat_name']) ?></span><?php endif; ?>
                <h1 class="featured-title"><?= h($featured['title']) ?></h1>
                <p class="featured-excerpt"><?= h($featured['excerpt'] ?: excerpt($featured['content'])) ?></p>
                <div class="article-meta">
                    <span class="author-name"><?= h($featured['username']) ?></span>
                    <span class="dot">·</span><span><?= datesFr($featured['published_at']) ?></span>
                    <span class="dot">·</span><span><?= (int)$featured['read_time'] ?> min</span>
                    <span class="dot">·</span><span class="meta-stat"><i class="fas fa-heart"></i> <?= (int)$featured['like_count'] ?></span>
                    <span class="dot">·</span><span class="meta-stat"><i class="fas fa-comment"></i> <?= (int)$featured['comment_count'] ?></span>
                </div>
            </a>
        </div>
        <?php if (!empty($secondary)): ?>
        <div class="secondary-stack">
            <?php foreach ($secondary as $art): ?>
                <a href="article.php?id=<?= $art['id'] ?>" class="secondary-card">
                    <?php if ($art['cat_name']): ?><span class="cat-tag" style="background:<?= h($art['cat_color']) ?>"><?= h($art['cat_name']) ?></span><?php endif; ?>
                    <div class="secondary-title"><?= h($art['title']) ?></div>
                    <p class="secondary-excerpt"><?= h($art['excerpt'] ?: excerpt($art['content'], 120)) ?></p>
                    <div class="article-meta">
                        <span class="author-name"><?= h($art['username']) ?></span>
                        <span class="dot">·</span><span><?= (int)$art['read_time'] ?> min</span>
                        <span class="dot">·</span><span class="meta-stat"><i class="fas fa-heart"></i> <?= (int)$art['like_count'] ?></span>
                        <span class="dot">·</span><span class="meta-stat"><i class="fas fa-comment"></i> <?= (int)$art['comment_count'] ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<div class="main-layout" id="articles">
    <main>
        <?php if (!empty($rest)): ?>
        <div class="section-rule" style="margin-bottom:32px;"><span class="section-rule-label"><?= $page > 1 ? 'Articles (page ' . $page . ')' : 'Tous les articles' ?></span><hr></div>
        <div class="articles-grid">
            <?php foreach ($rest as $art): ?>
                <a href="article.php?id=<?= $art['id'] ?>" class="article-card">
                    <?php if ($art['cover_image']): ?><img src="<?= h($art['cover_image']) ?>" alt="" class="article-card-img"><?php else: ?><div class="article-card-img-placeholder"><i class="fas fa-book-open"></i></div><?php endif; ?>
                    <?php if ($art['cat_name']): ?><span class="cat-tag" style="background:<?= h($art['cat_color']) ?>"><?= h($art['cat_name']) ?></span><?php endif; ?>
                    <div class="article-card-title"><?= h($art['title']) ?></div>
                    <p class="article-card-excerpt"><?= h($art['excerpt'] ?: excerpt($art['content'], 110)) ?></p>
                    <div class="article-meta">
                        <span class="author-name"><?= h($art['username']) ?></span>
                        <span class="dot">·</span><span><?= (int)$art['read_time'] ?> min</span>
                        <span class="dot">·</span><span class="meta-stat"><i class="fas fa-heart"></i> <?= (int)$art['like_count'] ?></span>
                        <span class="dot">·</span><span class="meta-stat"><i class="fas fa-comment"></i> <?= (int)$art['comment_count'] ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?= paginationLinks($page, $totalPages, 'index.php') ?>
        <?php elseif (!$featured): ?>
            <div class="empty"><i class="fas fa-feather-alt"></i><h3>Aucun article pour l'instant</h3><p>Soyez le premier à publier sur ReadSpace !</p><?php if (!isLoggedIn()): ?><br><a href="register.php" class="btn-gold">Créer un compte</a><?php endif; ?></div>
        <?php endif; ?>
    </main>

    <aside class="sidebar">
        <div class="sidebar-block">
            <div class="sidebar-title">La plateforme en chiffres</div>
            <div class="sidebar-stat"><span>Articles publiés</span><span class="sidebar-stat-num"><?= number_format($stats['total_articles'] ?? 0) ?></span></div>
            <div class="sidebar-stat"><span>Auteurs actifs</span><span class="sidebar-stat-num"><?= number_format($stats['total_authors'] ?? 0) ?></span></div>
            <div class="sidebar-stat"><span>Lectures totales</span><span class="sidebar-stat-num"><?= number_format($stats['total_views'] ?? 0) ?></span></div>
        </div>
        <div class="sidebar-block">
            <div class="sidebar-title">Catégories</div>
            <div class="cat-list">
                <?php foreach ($categories as $cat): ?>
                    <a href="category.php?slug=<?= h($cat['slug']) ?>" class="cat-item"><span class="cat-dot" style="background:<?= h($cat['color']) ?>"></span><?= h($cat['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if (!isAuthor()): ?>
        <div class="become-author-cta">
            <h3>Envie d'écrire ?</h3>
            <p>Rejoignez nos auteurs et partagez vos idées.</p>
            <a href="<?= isLoggedIn() ? 'become-author.php' : 'register.php' ?>" class="btn-gold"><?= isLoggedIn() ? 'Devenir auteur' : 'Créer un compte' ?></a>
        </div>
        <?php endif; ?>
    </aside>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
