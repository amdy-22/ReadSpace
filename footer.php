<?php
// footer.php - pied de page partage, liens contextuels.
$rs_base   = defined('BASE_URL') ? BASE_URL : '';
$rs_logged = function_exists('isLoggedIn') && isLoggedIn();
$rs_author = function_exists('isAuthor')   && isAuthor();
$rs_admin  = function_exists('isAdmin')    && isAdmin();
?>
<style>
.rs-footer { background:#1a1209; color:rgba(250,248,243,0.7); font-family:'Lora',Georgia,serif; margin-top:80px; padding:56px 40px 28px; }
.rs-footer-inner { max-width:1100px; margin:0 auto; display:flex; justify-content:space-between; gap:48px; flex-wrap:wrap; }
.rs-footer-brand { max-width:320px; }
.rs-footer-logo { font-family:'Playfair Display',serif; font-size:1.5rem; font-weight:800; color:#faf8f3; }
.rs-footer-logo span { color:#c9a84c; font-style:italic; }
.rs-footer-tagline { margin-top:12px; font-size:0.92rem; line-height:1.6; color:rgba(250,248,243,0.55); }
.rs-footer-cols { display:flex; gap:56px; flex-wrap:wrap; }
.rs-footer-col-title { font-family:'Syne',sans-serif; font-size:0.68rem; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:#c9a84c; margin-bottom:16px; }
.rs-footer-col a { display:block; color:rgba(250,248,243,0.7); text-decoration:none; font-size:0.9rem; margin-bottom:10px; transition:color .25s; }
.rs-footer-col a:hover { color:#faf8f3; }
.rs-footer-bottom { max-width:1100px; margin:40px auto 0; padding-top:24px; border-top:1px solid rgba(250,248,243,0.12); display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; font-family:'Syne',sans-serif; font-size:0.78rem; color:rgba(250,248,243,0.45); }
@media (max-width:640px) { .rs-footer-inner { flex-direction:column; gap:32px; } .rs-footer-bottom { flex-direction:column; align-items:flex-start; } }
</style>
<footer class="rs-footer">
    <div class="rs-footer-inner">
        <div class="rs-footer-brand">
            <div class="rs-footer-logo">Read<span>Space</span></div>
            <p class="rs-footer-tagline">La plateforme où les idées prennent vie. Lire, écrire, partager.</p>
        </div>
        <div class="rs-footer-cols">
            <div class="rs-footer-col">
                <div class="rs-footer-col-title">Explorer</div>
                <a href="<?= $rs_base ?>/index.php">Accueil</a>
                <a href="<?= $rs_base ?>/index.php#articles">Tous les articles</a>
            </div>
            <div class="rs-footer-col">
                <div class="rs-footer-col-title">Communauté</div>
                <?php if (!$rs_logged): ?>
                    <a href="<?= $rs_base ?>/login.php">Connexion</a>
                    <a href="<?= $rs_base ?>/register.php">S'inscrire</a>
                <?php else: ?>
                    <?php if ($rs_admin): ?><a href="<?= $rs_base ?>/admin/dashboard.php">Espace admin</a>
                    <?php elseif ($rs_author): ?><a href="<?= $rs_base ?>/author/dashboard.php">Écrire un article</a>
                    <?php else: ?><a href="<?= $rs_base ?>/become-author.php">Devenir auteur</a><?php endif; ?>
                    <a href="<?= $rs_base ?>/logout.php">Déconnexion</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="rs-footer-bottom">
        <span>&copy; <?= date('Y') ?> ReadSpace. Tous droits réservés.</span>
        <span>Fait avec soin.</span>
    </div>
</footer>
