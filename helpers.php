<?php
// ============================================
// helpers.php - fonctions utilitaires globales
// ============================================

/** Slug URL a partir d'un titre. */
function slugify(string $text): string {
    $text = mb_strtolower($text, 'UTF-8');
    $map  = ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
             'î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n'];
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', trim($text));
    return $text ?: 'article';
}

/** Slug unique pour les articles. */
function uniqueSlug(PDO $pdo, string $title): string {
    $base = slugify($title);
    $slug = $base;
    $i = 1;
    $st = $pdo->prepare("SELECT id FROM articles WHERE slug = ?");
    while (true) {
        $st->execute([$slug]);
        if (!$st->fetch()) break;
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

/** Temps de lecture estime (minutes). */
function readTime(string $content): int {
    return max(1, (int) round(str_word_count(strip_tags($content)) / 200));
}

/** Extrait propre d'un contenu. */
function excerpt(string $content, int $length = 160): string {
    $plain = preg_replace('/\s+/', ' ', trim(strip_tags($content)));
    if (mb_strlen($plain) <= $length) return $plain;
    return mb_substr($plain, 0, $length) . '…';
}

/** Date en francais (ex: 5 septembre 2026). */
function datesFr(?string $datetime): string {
    if (!$datetime) return '';
    $months = ['', 'janvier','février','mars','avril','mai','juin',
               'juillet','août','septembre','octobre','novembre','décembre'];
    $ts = strtotime($datetime);
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Date relative (il y a X min/h/j). */
function timeAgo(?string $datetime): string {
    if (!$datetime) return '';
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'à l\'instant';
    if ($diff < 3600)   return floor($diff/60) . ' min';
    if ($diff < 86400)  return floor($diff/3600) . 'h';
    if ($diff < 604800) return floor($diff/86400) . 'j';
    return datesFr($datetime);
}

/** Echappement HTML (accepte null). */
function h(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Libelle lisible d'un statut d'article. */
function statusLabel(string $status): string {
    return match($status) {
        'published'      => 'Publié',
        'rejected'       => 'Refusé',
        'draft'          => 'Brouillon',
        'pending_review' => 'En attente',
        default          => $status,
    };
}

/** Classe CSS d'un badge de statut. */
function statusClass(string $status): string {
    return match($status) {
        'published'      => 's-published',
        'rejected'       => 's-rejected',
        'draft'          => 's-draft',
        default          => 's-pending',
    };
}

/** Ajoute une notification en base. */
function addNotification(PDO $pdo, int $userId, string $type, string $title, string $message, array $data = []): void {
    $pdo->prepare("INSERT INTO notifications (user_id, type, title, message, data) VALUES (?,?,?,?,?)")
        ->execute([$userId, $type, $title, $message, $data ? json_encode($data) : null]);
}

/** Redirige avec un message flash. */
function redirectWith(string $url, string $type, string $message): never {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header("Location: $url");
    exit;
}

/** Affiche et efface le message flash. */
function flash(): string {
    if (empty($_SESSION['flash'])) return '';
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $icon = match($f['type']) {
        'success' => '✅', 'error' => '❌', 'warning' => '⚠️', default => 'ℹ️',
    };
    return "<div class='flash flash-{$f['type']}'>{$icon} " . h($f['message']) . "</div>";
}

/** Jeton CSRF. */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die('Token CSRF invalide.');
    }
}

/**
 * Retourne une cible de redirection interne sûre, ou null.
 * Rejette les URL absolues et protocol-relative (anti open-redirect).
 */
function safeRedirect(?string $url): ?string {
    if (!$url) return null;
    if (str_contains($url, '://')) return null;   // http://evil.com
    if (str_starts_with($url, '//')) return null;  // //evil.com
    if (str_starts_with($url, '\\')) return null;
    return $url; // chemin interne (relatif ou avec / initial)
}

/**
 * Televerse une image et retourne son chemin relatif (uploads/<subdir>/xxx.ext) ou null.
 * Renseigne $error en cas de probleme. $subdir : 'covers' | 'avatars'.
 */
function uploadImage(string $field, string $subdir, ?string &$error = null): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // aucun fichier envoye
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image trop lourde pour le serveur (augmentez upload_max_filesize / post_max_size dans php.ini).',
                UPLOAD_ERR_PARTIAL    => 'Fichier téléversé partiellement, réessayez.',
                UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant sur le serveur.',
                UPLOAD_ERR_CANT_WRITE => 'Écriture sur le disque impossible.',
                default               => 'Échec du téléversement (code ' . $file['error'] . ').',
            };
            return null;
        }
    if ($file['size'] > 3 * 1024 * 1024) { $error = 'Image trop lourde (max 3 Mo).'; return null; }

    $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp', 'image/gif'=>'gif'];
    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) { $error = 'Format non supporté (JPEG, PNG, WebP, GIF).'; return null; }

    $dir = __DIR__ . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        $error = 'Impossible de créer le dossier d\'upload.'; return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        $error = 'Impossible d\'enregistrer le fichier.'; return null;
    }
    return 'uploads/' . $subdir . '/' . $name; // chemin relatif a la racine du projet
}

/** Nombre de notifications non lues de l'utilisateur courant. */
function unreadCount(): int {
    $u = getCurrentUser();
    if (!$u) return 0;
    try {
        $q = getDB()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $q->execute([$u['id']]);
        return (int)$q->fetchColumn();
    } catch (\Throwable $e) { return 0; }
}

/** Génère les liens de pagination (Précédent / Page X sur Y / Suivant). */
function paginationLinks(int $page, int $totalPages, string $base): string {
    if ($totalPages <= 1) return '';
    $sep = str_contains($base, '?') ? '&' : '?';
    $out = '<div class="pagination">';
    $out .= $page > 1
        ? '<a href="' . h($base . $sep . 'page=' . ($page - 1)) . '">← Précédent</a>'
        : '<span class="pag-disabled">← Précédent</span>';
    $out .= '<span class="pag-info">Page ' . $page . ' sur ' . $totalPages . '</span>';
    $out .= $page < $totalPages
        ? '<a href="' . h($base . $sep . 'page=' . ($page + 1)) . '">Suivant →</a>'
        : '<span class="pag-disabled">Suivant →</span>';
    return $out . '</div>';
}