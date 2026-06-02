<?php
// ============================================================
// Fonctions utilitaires globales
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Category.php';
require_once __DIR__ . '/../classes/Transaction.php';
require_once __DIR__ . '/../classes/Budget.php';
require_once __DIR__ . '/../classes/Alert.php';

// Démarre la session si pas déjà démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── Authentification ─────────────────────────────────────────

/**
 * Redirige vers login si non connecté
 */
function requireAuth(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . rootUrl('auth/login.php'));
        exit;
    }
}

/**
 * Redirige vers dashboard si non admin
 */
function requireAdmin(): void
{
    requireAuth();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: ' . rootUrl('pages/dashboard.php'));
        exit;
    }
}

/** Vérifie si l'utilisateur est connecté */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Vérifie si l'utilisateur est admin */
function isAdmin(): bool
{
    return ($_SESSION['user_role'] ?? '') === 'admin';
}

/** Retourne l'ID de l'utilisateur connecté */
function currentUserId(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

/** Retourne le nom de l'utilisateur connecté */
function currentUserName(): string
{
    return $_SESSION['user_nom'] ?? 'Utilisateur';
}

// ── CSRF ──────────────────────────────────────────────────────

/**
 * Génère (ou retourne existant) le token CSRF de la session
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Champ input hidden CSRF pour les formulaires
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Vérifie le token CSRF — arrête l'exécution si invalide
 */
function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Requête invalide (CSRF).');
    }
}

// ── Sanitisation ──────────────────────────────────────────────

/** Échappe une valeur pour affichage HTML */
function e(mixed $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Nettoie une chaîne (trim + strip_tags) */
function sanitizeString(string $val): string
{
    return trim(strip_tags($val));
}

/** Valide un email */
function isValidEmail(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/** Valide un montant positif */
function isValidAmount(mixed $val): bool
{
    return is_numeric($val) && (float) $val > 0;
}

// ── Flash messages ────────────────────────────────────────────

/**
 * Enregistre un message flash (success|error|warning|info)
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Affiche et efface les messages flash
 */
function renderFlash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $icon = match($f['type']) {
            'success' => '✔',
            'error'   => '✘',
            'warning' => '⚠',
            default   => 'ℹ',
        };
        $html .= '<div class="alert alert-' . e($f['type']) . '">'
               . '<span class="alert-icon">' . $icon . '</span>'
               . e($f['message'])
               . '<button class="alert-close" onclick="this.parentElement.remove()">×</button>'
               . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

// ── Formatage ─────────────────────────────────────────────────

/** Formate un montant en euros */
function money(float $amount): string
{
    return number_format($amount, 2, ',', ' ') . ' €';
}

/** Formate une date SQL en format lisible */
function dateFR(string $date): string
{
    return date('d/m/Y', strtotime($date));
}

/** Calcule le pourcentage de consommation */
function pct(float $consomme, float $plafond): float
{
    if ($plafond <= 0) return 0;
    return min(round(($consomme / $plafond) * 100, 1), 999);
}

/** Retourne la classe CSS pour un pourcentage de consommation */
function budgetStatusClass(float $pct): string
{
    if ($pct >= 100) return 'danger';
    if ($pct >= 80)  return 'warning';
    return 'success';
}

/** URL absolue à partir de la racine du projet */
function rootUrl(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

// ── Pagination ────────────────────────────────────────────────

/** Génère les liens de pagination */
function pagination(int $total, int $perPage, int $currentPage, string $url): string
{
    $pages = (int) ceil($total / $perPage);
    if ($pages <= 1) return '';

    $sep  = str_contains($url, '?') ? '&' : '?';
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $active = $i === $currentPage ? ' active' : '';
        $html  .= '<a href="' . e($url . $sep . 'page=' . $i) . '" class="page-link' . $active . '">' . $i . '</a>';
    }
    $html .= '</nav>';
    return $html;
}
