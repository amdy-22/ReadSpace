<?php
require_once '../config/database.php';
require_once '../helpers.php';
require_once '../services/ModerationService.php';
require_once '../services/MailService.php';

requireAuthor();
$user = getCurrentUser();
$pdo  = getDB();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$error = '';

$draftId = (int)($_GET['id'] ?? 0);
$draft = null;
if ($draftId) {
    $st = $pdo->prepare("SELECT * FROM articles WHERE id = ? AND author_id = ?");
    $st->execute([$draftId, $user['id']]);
    $draft = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $title      = trim($_POST['title'] ?? '');
    $content    = trim($_POST['content'] ?? '');
    $categoryId = ((int)($_POST['category_id'] ?? 0)) ?: null;
    $excerptIn  = trim($_POST['excerpt'] ?? '');
    $action     = $_POST['action'] ?? 'save_draft';

    $readMin      = readTime($content);
    $excerptFinal = $excerptIn ?: excerpt($content);

    // Upload de la couverture (une seule fois, applique aux deux actions)
    $upErr = null;
    $coverUploaded = uploadImage('cover_image', 'covers', $upErr);
    $cover = $coverUploaded ?? ($draft['cover_image'] ?? null);

    if ($upErr) {
        $error = $upErr;
    }
    // ---------- Soumission a la moderation : validation stricte ----------
    elseif ($action === 'submit_review') {
        if (!$title || strlen($title) < 5) {
            $error = 'Le titre doit contenir au moins 5 caractères.';
        } elseif (strlen($content) < 2500) {
            $error = 'Le contenu doit contenir au moins 2500 caractères (actuellement ' . strlen($content) . ').';
        } else {
            $slug = $draft['slug'] ?? uniqueSlug($pdo, $title);
            $mod  = ModerationService::analyze($title, $content);
            switch ($mod['decision']) {
                case 'publish': $status = 'published';      $publishedAt = ($draft['published_at'] ?? null) ?: date('Y-m-d H:i:s'); break;
                case 'reject':  $status = 'rejected';       $publishedAt = null; break;
                default:        $status = 'pending_review'; $publishedAt = null;
            }
            $flags = json_encode($mod['flags']); $score = $mod['score']; $note = $mod['note'];

            if ($draftId && $draft) {
                $st = $pdo->prepare("UPDATE articles SET title=?, slug=?, content=?, excerpt=?, category_id=?, cover_image=?, status=?, moderation_score=?, moderation_flags=?, moderation_note=?, read_time=?, published_at=?, updated_at=NOW() WHERE id=? AND author_id=?");
                $st->execute([$title,$slug,$content,$excerptFinal,$categoryId,$cover,$status,$score,$flags,$note,$readMin,$publishedAt,$draftId,$user['id']]);
                $articleId = $draftId;
            } else {
                $st = $pdo->prepare("INSERT INTO articles (author_id, category_id, title, slug, content, excerpt, cover_image, status, moderation_score, moderation_flags, moderation_note, read_time, published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $st->execute([$user['id'],$categoryId,$title,$slug,$content,$excerptFinal,$cover,$status,$score,$flags,$note,$readMin,$publishedAt]);
                $articleId = (int)$pdo->lastInsertId();
            }

            if ($status === 'published') {
                MailService::sendArticleAccepted($user['email'], $user['username'], $title);
                addNotification($pdo, $user['id'], 'article_published', '🎉 Article publié !', "Votre article « $title » est en ligne.", ['article_id'=>$articleId]);
                redirectWith('../index.php', 'success', 'Votre article a été approuvé et publié !');
            } elseif ($status === 'pending_review') {
                addNotification($pdo, $user['id'], 'article_review', '⏳ En vérification', "Votre article « $title » est en cours de vérification.");
                redirectWith('dashboard.php', 'info', 'Article soumis, en cours de vérification.');
            } else {
                MailService::sendArticleRejected($user['email'], $user['username'], $title, $note);
                addNotification($pdo, $user['id'], 'article_rejected', '❌ Article refusé', "Votre article « $title » n'a pas passé la modération.", ['note'=>$note]);
                redirectWith('dashboard.php', 'error', 'Article refusé par la modération. ' . $note);
            }
        }
    }
    // ---------- Brouillon : un titre suffit ----------
    else {
        if (!$title) {
            $error = 'Donnez au moins un titre pour sauvegarder votre brouillon.';
        } else {
            if ($draftId && $draft) {
                $st = $pdo->prepare("UPDATE articles SET title=?, content=?, excerpt=?, category_id=?, cover_image=?, read_time=?, updated_at=NOW() WHERE id=? AND author_id=? AND status IN('draft','rejected')");
                $st->execute([$title,$content,$excerptFinal,$categoryId,$cover,$readMin,$draftId,$user['id']]);
                $articleId = $draftId;
            } else {
                $slug = uniqueSlug($pdo, $title);
                $st = $pdo->prepare("INSERT INTO articles (author_id, category_id, title, slug, content, excerpt, cover_image, status, read_time) VALUES (?,?,?,?,?,?,?, 'draft', ?)");
                $st->execute([$user['id'],$categoryId,$title,$slug,$content,$excerptFinal,$cover,$readMin]);
                $articleId = (int)$pdo->lastInsertId();
            }
            redirectWith('write.php?id=' . $articleId, 'success', 'Brouillon sauvegardé.');
        }
    }
}

$pageTitle = ($draft ? 'Modifier' : 'Rédiger') . ' un article - ReadSpace';
include '../head.php';
?>
<nav>
    <a class="nav-logo" href="../index.php">Read<span>Space</span></a>
    <div class="nav-actions">
        <a class="nav-bell" href="../notifications.php" aria-label="Notifications"><i class="fas fa-bell"></i><?php $u = unreadCount(); if ($u > 0): ?><span class="nav-bell-badge"><?= $u > 9 ? '9+' : $u ?></span><?php endif; ?></a>
        <a href="dashboard.php" style="margin-left:16px;">← Mes articles</a>
    </div>
</nav>
<?= flash() ?>
<div class="editor-layout">
    <div class="editor-header">
        <h1><?= $draft ? 'Modifier l\'article' : 'Rédiger un article' ?></h1>
        <p>Sauvegardez à tout moment. Cliquez sur <strong>Faire valider</strong> quand l'article est prêt (2500 caractères minimum).</p>
    </div>
    <?php if ($error): ?><div class="alert alert-error">❌ <?= h($error) ?></div><?php endif; ?>

    <form method="POST" action="" id="articleForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" id="formAction" value="save_draft">

        <div class="field-group">
            <label>Titre de l'article *</label>
            <input type="text" name="title" id="title" placeholder="Un titre accrocheur..." required value="<?= h($draft['title'] ?? ($_POST['title'] ?? '')) ?>">
        </div>
        <div class="field-group">
            <label>Catégorie</label>
            <select name="category_id">
                <option value="">— Aucune catégorie —</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= (($draft['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field-group">
            <label>Image de couverture <span style="font-weight:400;text-transform:none;letter-spacing:0">(optionnelle, JPEG/PNG/WebP, max 3 Mo)</span></label>
            <?php if (!empty($draft['cover_image'])): ?>
                <div style="margin-bottom:10px;"><img src="../<?= h($draft['cover_image']) ?>" alt="couverture actuelle" style="max-width:220px;border-radius:6px;"></div>
            <?php endif; ?>
            <input type="file" name="cover_image" accept="image/*">
        </div>
        <div class="field-group">
            <label>Résumé <span style="font-weight:400;text-transform:none;letter-spacing:0">(optionnel, affiché sur l'accueil)</span></label>
            <input type="text" name="excerpt" placeholder="Une phrase qui donne envie de lire..." value="<?= h($draft['excerpt'] ?? ($_POST['excerpt'] ?? '')) ?>">
        </div>
        <div class="field-group">
            <label>Contenu <span style="font-weight:400;text-transform:none;letter-spacing:0">(2500 caractères minimum pour valider)</span></label>
            <div class="toolbar">
                <button type="button" class="toolbar-btn" onclick="wrapText('**','**')"><b>G</b></button>
                <button type="button" class="toolbar-btn" onclick="wrapText('*','*')"><i>I</i></button>
                <button type="button" class="toolbar-btn" onclick="wrapText('[', '](https://)')">Lien</button>
                <button type="button" class="toolbar-btn" onclick="insertLine('## ')">Titre</button>
                <button type="button" class="toolbar-btn" onclick="insertLine('---')">Séparateur</button>
                <button type="button" class="toolbar-btn" onclick="insertLine('> ')">Citation</button>
                <button type="button" class="toolbar-btn" onclick="insertLine('- ')">Liste</button>
            </div>
            <div class="content-wrapper">
                <textarea id="content" name="content" placeholder="Rédigez votre article ici..."><?= h($draft['content'] ?? ($_POST['content'] ?? '')) ?></textarea>
            </div>
            <div class="char-counter">
                <span><span id="charCount">0</span> / 2500 caractères pour valider <span id="readTimeEst" style="margin-left:12px;color:var(--gold);"></span></span>
                <div class="char-bar"><div class="char-bar-fill" id="charBarFill"></div></div>
            </div>
        </div>
        <?php $isPublished = ($draft && $draft['status'] === 'published'); ?>
        <?php if ($isPublished): ?><div class="alert alert-info" style="margin-bottom:16px;">Cet article est publié. Toute modification devra repasser par la modération.</div><?php endif; ?>
        <div class="editor-actions">
            <?php if (!$isPublished): ?><button type="button" class="btn-draft" onclick="submitForm('save_draft')"><i class="fas fa-save"></i> Sauvegarder brouillon</button><?php endif; ?>
            <button type="button" class="btn-submit-review" onclick="submitReview()"><i class="fas fa-paper-plane"></i> <?= $isPublished ? 'Mettre à jour' : 'Faire valider' ?></button>
            <div class="moderation-hint"><i class="fas fa-robot"></i> Modération automatique par IA</div>
        </div>
    </form>
</div>

<div class="mod-overlay" id="modOverlay">
    <div class="mod-card"><div class="mod-spinner"></div><div class="mod-title">Analyse en cours…</div><p class="mod-text">Notre IA examine votre article. Cela prend quelques secondes.</p></div>
</div>

<?php include '../footer.php'; ?>
<script>
    const textarea = document.getElementById('content');
    const titleInput = document.getElementById('title');
    const charCount = document.getElementById('charCount');
    const barFill = document.getElementById('charBarFill');
    const readTimeEst = document.getElementById('readTimeEst');
    const hasDraftId = <?= $draftId ? 'true' : 'false' ?>;

    function updateCount() {
        const len = textarea.value.length;
        charCount.textContent = len.toLocaleString('fr');
        barFill.style.width = Math.min(len / 2500 * 100, 100) + '%';
        barFill.classList.toggle('ok', len >= 2500);
        const words = textarea.value.trim().split(/\s+/).filter(Boolean).length;
        readTimeEst.textContent = '≈ ' + Math.max(1, Math.round(words / 200)) + ' min de lecture';
    }
    textarea.addEventListener('input', updateCount); updateCount();

    function submitForm(action){ document.getElementById('formAction').value = action; document.getElementById('articleForm').submit(); }
    function submitReview(){
        if (titleInput.value.trim().length < 5) { alert('Le titre doit contenir au moins 5 caractères.'); return; }
        if (textarea.value.length < 2500) { alert('Votre article doit contenir au moins 2500 caractères pour être validé (actuellement ' + textarea.value.length.toLocaleString('fr') + ').'); return; }
        document.getElementById('modOverlay').classList.add('active'); submitForm('submit_review');
    }
    function wrapText(before, after){
        const s = textarea.selectionStart, e = textarea.selectionEnd, sel = textarea.value.substring(s, e);
        textarea.value = textarea.value.substring(0, s) + before + sel + after + textarea.value.substring(e);
        textarea.focus(); textarea.selectionStart = s + before.length; textarea.selectionEnd = e + before.length; updateCount();
    }
    function insertLine(prefix){
        const s = textarea.selectionStart;
        textarea.value = textarea.value.substring(0, s) + '\n' + prefix + textarea.value.substring(s);
        textarea.focus(); updateCount();
    }
    // Auto-save (brouillon existant uniquement) sans re-uploader la couverture
    if (hasDraftId) {
        setInterval(() => {
            if (!titleInput.value.trim()) return;
            const data = new FormData(document.getElementById('articleForm'));
            data.set('action', 'save_draft');
            data.delete('cover_image');
            fetch('', { method: 'POST', body: data }).catch(() => {});
        }, 60000);
    }
</script>
</body>
</html>
