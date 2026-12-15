<?php
require_once 'config/database.php';
require_once 'helpers.php';

$pdo = getDB();
$q   = trim($_GET['q'] ?? '');

$perPage = 12;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$articles = []; $total = 0; $totalPages = 1;
if ($q !== '') {
    $like = '%' . $q . '%';
    $ct = $pdo->prepare("SELECT COUNT(*) FROM articles a JOIN users u ON a.author_id=u.id WHERE a.status='published' AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ? OR u.username LIKE ?)");
    $ct->execute([$like, $like, $like, $like]);
    $total = (int)$ct->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));

    $st = $pdo->prepare("
        SELECT a.*, u.username, c.name AS cat_name, c.color AS cat_color,
            (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) AS like_count,
            (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) AS comment_count
        FROM articles a JOIN users u ON a.author_id = u.id LEFT JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'published' AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ? OR u.username LIKE ?)
        ORDER BY a.published_at DESC
        LIMIT ? OFFSET ?
    ");
    $st->bindValue(1, $like); $st->bindValue(2, $like); $st->bindValue(3, $like); $st->bindValue(4, $like);
    $st->bindValue(5, $perPage, PDO::PARAM_INT);
    $st->bindValue(6, $offset, PDO::PARAM_INT);
    $st->execute();
    $articles = $st->fetchAll();
}

$pageTitle = ($q !== '' ? 'Recherche : ' . $q : 'Recherche') . ' - ReadSpace';
include 'head.php';
include 'nav.php';
?>
<div class="search-head">
    <h1>Recherche</h1>
    <?php if ($q !== ''): ?><p><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?> pour « <?= h($q) ?> »</p><?php endif; ?>
</div>
<div class="search-box">
    <form method="GET" action="search.php">
        <input type="text" name="q" value="<?= h($q) ?>" placeholder="Rechercher un article, un auteur..." autofocus>
        <button type="submit" class="btn">Rechercher</button>
    </form>
</div>

<div class="main-layout" style="grid-template-columns:1fr;">
    <main>
        <?php if ($q === ''): ?>
            <div class="empty"><i class="fas fa-magnifying-glass"></i><h3>Que cherchez-vous ?</h3><p>Tapez un mot-clé ci-dessus.</p></div>
        <?php elseif (empty($articles)): ?>
            <div class="empty"><i class="fas fa-magnifying-glass"></i><h3>Aucun résultat</h3><p>Essayez d'autres mots-clés.</p></div>
        <?php else: ?>
            <div class="articles-grid">
                <?php foreach ($articles as $art): ?>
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
            <?= paginationLinks($page, $totalPages, 'search.php?q=' . urlencode($q)) ?>
        <?php endif; ?>
    </main>
</div>
<?php include 'footer.php'; ?>
</body>
</html>
