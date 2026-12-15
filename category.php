<?php
require_once 'config/database.php';
require_once 'helpers.php';

$pdo  = getDB();
$slug = trim($_GET['slug'] ?? '');

$catStmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$catStmt->execute([$slug]);
$category = $catStmt->fetch();

if (!$category) {
    http_response_code(404);
    $pageTitle = 'Catégorie introuvable - ReadSpace';
    include 'head.php';
    include 'nav.php';
    echo '<section class="hero-section"><div class="empty"><i class="fas fa-folder-open"></i><h3>Catégorie introuvable</h3><p>Cette catégorie n\'existe pas.</p><br><a href="index.php" class="btn-gold">Retour à l\'accueil</a></div></section>';
    include 'footer.php';
    echo '</body></html>';
    exit;
}

$perPage = 12;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$ct = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE status='published' AND category_id = ?");
$ct->execute([$category['id']]);
$total = (int)$ct->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$st = $pdo->prepare("
    SELECT a.*, u.username,
        (SELECT COUNT(*) FROM likes l WHERE l.article_id = a.id) AS like_count,
        (SELECT COUNT(*) FROM comments cm WHERE cm.article_id = a.id AND cm.is_approved = 1) AS comment_count
    FROM articles a JOIN users u ON a.author_id = u.id
    WHERE a.status = 'published' AND a.category_id = ?
    ORDER BY a.published_at DESC
    LIMIT ? OFFSET ?
");
$st->bindValue(1, $category['id'], PDO::PARAM_INT);
$st->bindValue(2, $perPage, PDO::PARAM_INT);
$st->bindValue(3, $offset, PDO::PARAM_INT);
$st->execute();
$articles = $st->fetchAll();
$count = count($articles);

$pageTitle = $category['name'] . ' - ReadSpace';
include 'head.php';
include 'nav.php';
?>

<section class="hero-section">
    <div class="section-rule">
        <span class="section-rule-label" style="display:flex;align-items:center;gap:8px;">
            <span style="width:10px;height:10px;border-radius:50%;background:<?= h($category['color']) ?>;display:inline-block;"></span>Catégorie
        </span><hr>
    </div>
    <h1 style="font-family:'Playfair Display',serif;font-size:clamp(2rem,4vw,3rem);font-weight:800;letter-spacing:-0.02em;margin-bottom:8px;"><?= h($category['name']) ?></h1>
    <p style="color:var(--gray);font-family:'Syne',sans-serif;font-size:0.85rem;"><?= $total ?> article<?= $total > 1 ? 's' : '' ?> publié<?= $total > 1 ? 's' : '' ?></p>
</section>

<div class="main-layout" style="grid-template-columns:1fr;">
    <main>
        <?php if ($count === 0): ?>
            <div class="empty"><i class="fas fa-feather-alt"></i><h3>Aucun article dans cette catégorie</h3><p>Revenez bientôt.</p></div>
        <?php else: ?>
            <div class="articles-grid">
                <?php foreach ($articles as $art): ?>
                    <a href="article.php?id=<?= $art['id'] ?>" class="article-card">
                        <?php if ($art['cover_image']): ?>
                            <img src="<?= h($art['cover_image']) ?>" alt="" class="article-card-img">
                        <?php else: ?>
                            <div class="article-card-img-placeholder"><i class="fas fa-book-open"></i></div>
                        <?php endif; ?>
                        <span class="cat-tag" style="background:<?= h($category['color']) ?>"><?= h($category['name']) ?></span>
                        <div class="article-card-title"><?= h($art['title']) ?></div>
                        <p class="article-card-excerpt"><?= h($art['excerpt'] ?: excerpt($art['content'], 110)) ?></p>
                        <div class="article-meta">
                            <span class="author-name"><?= h($art['username']) ?></span>
                            <span class="dot">·</span><span><?= (int)$art['read_time'] ?> min</span>
                            <span class="dot">·</span><span><?= timeAgo($art['published_at']) ?></span>
                            <span class="dot">·</span><span class="meta-stat"><i class="fas fa-heart"></i> <?= (int)$art['like_count'] ?></span>
                            <span class="dot">·</span><span class="meta-stat"><i class="fas fa-comment"></i> <?= (int)$art['comment_count'] ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?= paginationLinks($page, $totalPages, 'category.php?slug=' . urlencode($slug)) ?>
        <?php endif; ?>
    </main>
</div>

<?php include 'footer.php'; ?>
</body>
</html>
