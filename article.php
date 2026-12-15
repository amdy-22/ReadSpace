<?php
require_once 'config/database.php';
require_once 'helpers.php';
if (is_file(__DIR__ . '/vendor/autoload.php')) require_once __DIR__ . '/vendor/autoload.php';

$pdo = getDB();
$id  = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("
    SELECT a.*, u.username, u.avatar, u.bio, c.name AS cat_name, c.color AS cat_color
    FROM articles a
    JOIN users u ON a.author_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.id = ? AND a.status = 'published'
");
$st->execute([$id]);
$article = $st->fetch();

if (!$article) {
    http_response_code(404);
    $pageTitle = 'Article introuvable - ReadSpace';
    include 'head.php'; include 'nav.php';
    echo '<section class="hero-section"><div class="empty"><i class="fas fa-file-circle-xmark"></i><h3>Article introuvable</h3><p>Cet article n\'existe pas ou n\'est plus publié.</p><br><a href="index.php" class="btn-gold">Retour à l\'accueil</a></div></section>';
    include 'footer.php'; echo '</body></html>'; exit;
}

// ---------- Actions (reagir / commenter) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Invite -> page d'inscription, avec retour sur cet article
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/register.php?redirect=' . urlencode('article.php?id=' . $id));
        exit;
    }
    verifyCsrf();
    $me = getCurrentUser();
    $action = $_POST['action'] ?? '';

    if ($action === 'like') {
        $chk = $pdo->prepare("SELECT id FROM likes WHERE article_id = ? AND user_id = ?");
        $chk->execute([$id, $me['id']]);
        if ($chk->fetch()) {
            $pdo->prepare("DELETE FROM likes WHERE article_id = ? AND user_id = ?")->execute([$id, $me['id']]);
        } else {
            $pdo->prepare("INSERT INTO likes (article_id, user_id) VALUES (?,?)")->execute([$id, $me['id']]);
        }
        header('Location: ' . BASE_URL . '/article.php?id=' . $id . '#reactions'); exit;
    }

    if ($action === 'comment') {
        $body = trim($_POST['content'] ?? '');
        if (mb_strlen($body) >= 2 && mb_strlen($body) <= 2000) {
            $pdo->prepare("INSERT INTO comments (article_id, user_id, content) VALUES (?,?,?)")
                ->execute([$id, $me['id'], $body]);
        }
        header('Location: ' . BASE_URL . '/article.php?id=' . $id . '#comments'); exit;
    }
    header('Location: ' . BASE_URL . '/article.php?id=' . $id); exit;
}

// Increment vues : une seule fois par session pour cet article
if (empty($_SESSION['viewed_articles']) || !in_array($id, $_SESSION['viewed_articles'], true)) {
    $pdo->prepare("UPDATE articles SET views = views + 1 WHERE id = ?")->execute([$id]);
    $_SESSION['viewed_articles'][] = $id;
}

// Reactions
$lc = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE article_id = ?");
$lc->execute([$id]);
$likeCount = (int)$lc->fetchColumn();
$liked = false;
if (isLoggedIn()) {
    $lk = $pdo->prepare("SELECT 1 FROM likes WHERE article_id = ? AND user_id = ?");
    $lk->execute([$id, getCurrentUser()['id']]);
    $liked = (bool)$lk->fetchColumn();
}

// Commentaires
$cq = $pdo->prepare("
    SELECT c.*, u.username, u.avatar
    FROM comments c JOIN users u ON c.user_id = u.id
    WHERE c.article_id = ? AND c.is_approved = 1
    ORDER BY c.created_at DESC
");
$cq->execute([$id]);
$comments = $cq->fetchAll();

// Articles similaires
$similar = $pdo->prepare("
    SELECT a.id, a.title, a.read_time, a.cover_image, u.username
    FROM articles a JOIN users u ON a.author_id = u.id
    WHERE a.status='published' AND a.id != ? AND a.category_id <=> ?
    LIMIT 3
");
$similar->execute([$id, $article['category_id']]);
$similarArticles = $similar->fetchAll();

// Rendu Markdown via Parsedown en mode securise (repli si non installe)
function simpleMarkdown(string $text): string {
    if (!class_exists('Parsedown')) {
        return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
    }
    static $pd = null;
    if ($pd === null) {
        $pd = new Parsedown();
        $pd->setSafeMode(true);       // echappe le HTML brut (contenu utilisateur)
        $pd->setBreaksEnabled(true);  // un retour a la ligne = <br>
    }
    return $pd->text($text);
}

$authorInitial = mb_strtoupper(mb_substr($article['username'], 0, 1));
$registerBack  = 'register.php?redirect=' . urlencode('article.php?id=' . $id);
$pageTitle = $article['title'] . ' - ReadSpace';
$pageHead  = '<meta name="description" content="' . h($article['excerpt'] ?: excerpt($article['content'])) . '">';
include 'head.php';
include 'nav.php';
?>
<div class="progress-bar" id="progressBar"></div>

<article class="article-wrap">
    <?php if ($article['cat_name']): ?>
        <span class="article-category" style="background:<?= h($article['cat_color']) ?>"><?= h($article['cat_name']) ?></span>
    <?php endif; ?>
    <h1 class="article-title"><?= h($article['title']) ?></h1>
    <div class="article-top-meta">
        <div class="author-chip">
            <div class="author-avatar"><?php if ($article['avatar']): ?><img src="<?= h($article['avatar']) ?>" alt=""><?php else: ?><?= $authorInitial ?><?php endif; ?></div>
            <strong><?= h($article['username']) ?></strong>
        </div>
        <span class="meta-dot">·</span><span><?= datesFr($article['published_at']) ?></span>
        <span class="meta-dot">·</span><span><?= (int)$article['read_time'] ?> min de lecture</span>
        <span class="meta-dot">·</span><span><i class="fas fa-eye" style="font-size:0.7rem"></i> <?= number_format($article['views']) ?></span>
    </div>
    <?php if ($article['cover_image']): ?><img src="<?= h($article['cover_image']) ?>" alt="" class="cover-img"><?php endif; ?>

    <div class="article-content"><?= simpleMarkdown($article['content']) ?></div>

    <!-- Reactions -->
    <div class="reaction-bar" id="reactions">
        <?php if (isLoggedIn()): ?>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="like">
                <button type="submit" class="like-btn <?= $liked ? 'liked' : '' ?>">
                    <i class="<?= $liked ? 'fas' : 'far' ?> fa-heart"></i> <?= $liked ? 'Aimé' : 'J\'aime' ?>
                </button>
            </form>
        <?php else: ?>
            <a class="like-btn" href="<?= $registerBack ?>"><i class="far fa-heart"></i> J'aime</a>
        <?php endif; ?>
        <span class="like-count"><?= $likeCount ?> réaction<?= $likeCount > 1 ? 's' : '' ?></span>
    </div>

    <!-- Auteur -->
    <div class="author-box">
        <div class="author-box-avatar"><?php if ($article['avatar']): ?><img src="<?= h($article['avatar']) ?>" alt=""><?php else: ?><?= $authorInitial ?><?php endif; ?></div>
        <div>
            <div class="author-box-name"><?= h($article['username']) ?></div>
            <div class="author-box-bio"><?= h($article['bio'] ?: 'Auteur sur ReadSpace.') ?></div>
        </div>
    </div>
</article>

<!-- Commentaires -->
<section class="comments-section" id="comments">
    <div class="section-rule"><span class="section-rule-label">Commentaires (<?= count($comments) ?>)</span><hr></div>

    <?php if (isLoggedIn()): ?>
        <form method="POST" class="comment-form">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="comment">
            <textarea name="content" maxlength="2000" placeholder="Partagez votre avis..." required></textarea>
            <button type="submit" class="btn">Publier le commentaire</button>
        </form>
    <?php else: ?>
        <div class="comment-cta">
            <p>Rejoignez la conversation.</p>
            <a href="<?= $registerBack ?>" class="btn-gold">Inscrivez-vous pour commenter</a>
        </div>
    <?php endif; ?>

    <?php if (empty($comments)): ?>
        <div class="comments-empty">Aucun commentaire pour l'instant. Soyez le premier à réagir !</div>
    <?php else: foreach ($comments as $c):
        $ci = mb_strtoupper(mb_substr($c['username'], 0, 1)); ?>
        <div class="comment">
            <div class="comment-avatar"><?php if ($c['avatar']): ?><img src="<?= h($c['avatar']) ?>" alt=""><?php else: ?><?= $ci ?><?php endif; ?></div>
            <div>
                <div class="comment-head"><span class="who"><?= h($c['username']) ?></span> <span class="when">· <?= timeAgo($c['created_at']) ?></span></div>
                <div class="comment-body"><?= nl2br(h($c['content'])) ?></div>
            </div>
        </div>
    <?php endforeach; endif; ?>
</section>

<?php if (!empty($similarArticles)): ?>
<div class="similar-section">
    <div class="section-rule"><span class="section-rule-label">Dans la même catégorie</span><hr></div>
    <div class="similar-grid">
        <?php foreach ($similarArticles as $s): ?>
            <a href="article.php?id=<?= $s['id'] ?>" class="sim-card">
                <?php if ($s['cover_image']): ?><img src="<?= h($s['cover_image']) ?>" alt="" class="sim-img"><?php else: ?><div class="sim-img-placeholder"><i class="fas fa-book-open"></i></div><?php endif; ?>
                <div class="sim-title"><?= h($s['title']) ?></div>
                <div class="sim-meta"><?= h($s['username']) ?> · <?= (int)$s['read_time'] ?> min</div>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>
<script>
    window.addEventListener('scroll', () => {
        const total = document.body.scrollHeight - window.innerHeight;
        document.getElementById('progressBar').style.width = (window.scrollY / total * 100) + '%';
    });
</script>
</body>
</html>
