<?php
require_once __DIR__ . '/includes/functions.php';

// Redirige vers le dashboard si connecté, sinon vers la page d'accueil
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BudgetCollab — Gestion collaborative de budget</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        body { display: block; }
        .landing { min-height: 100vh; }
        .hero {
            background: linear-gradient(135deg, #1E293B 0%, #1D4ED8 60%, #059669 100%);
            color: #fff;
            padding: 80px 20px;
            text-align: center;
        }
        .hero h1 { font-size: 2.8rem; font-weight: 900; margin-bottom: 16px; }
        .hero p  { font-size: 1.15rem; opacity: .85; max-width: 560px; margin: 0 auto 32px; }
        .hero-cta { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            max-width: 1000px;
            margin: 48px auto;
            padding: 0 20px;
        }
        .feature-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 28px 22px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        .feature-icon { font-size: 2.4rem; display: block; margin-bottom: 14px; }
        .feature-title { font-weight: 700; margin-bottom: 8px; }
        .feature-desc  { font-size: .875rem; color: var(--text-muted); }
        .landing-footer {
            text-align: center;
            padding: 24px;
            color: var(--text-muted);
            border-top: 1px solid var(--border);
            font-size: .875rem;
        }
    </style>
</head>
<body class="landing">

<nav style="background:var(--sidebar-bg);padding:0 24px;height:60px;display:flex;align-items:center;justify-content:space-between;">
    <div style="color:#fff;font-size:1.1rem;font-weight:700;">💰 BudgetCollab</div>
    <div style="display:flex;gap:12px;">
        <a href="<?= BASE_URL ?>auth/login.php"    class="btn btn-ghost" style="color:#fff;border-color:rgba(255,255,255,.3);">Connexion</a>
        <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary">S'inscrire</a>
    </div>
</nav>

<div class="hero">
    <div style="font-size:4rem;margin-bottom:12px;">💰</div>
    <h1>Gérez votre budget<br>ensemble</h1>
    <p>BudgetCollab est l'outil collaboratif pour suivre vos revenus, dépenses et budgets partagés — en temps réel.</p>
    <div class="hero-cta">
        <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-success" style="font-size:1rem;padding:12px 28px;">
            Commencer gratuitement
        </a>
        <a href="<?= BASE_URL ?>auth/login.php" class="btn btn-ghost" style="font-size:1rem;padding:12px 28px;color:#fff;border-color:rgba(255,255,255,.4);">
            Se connecter
        </a>
    </div>
</div>

<div class="features">
    <div class="feature-card">
        <span class="feature-icon">📊</span>
        <div class="feature-title">Tableau de bord complet</div>
        <div class="feature-desc">Visualisez vos finances avec des graphiques interactifs : camembert, courbes d'évolution, histogrammes.</div>
    </div>
    <div class="feature-card">
        <span class="feature-icon">👥</span>
        <div class="feature-title">Budgets collaboratifs</div>
        <div class="feature-desc">Invitez des membres à partager un budget commun. Suivez les contributions de chacun en temps réel.</div>
    </div>
    <div class="feature-card">
        <span class="feature-icon">🔔</span>
        <div class="feature-title">Alertes intelligentes</div>
        <div class="feature-desc">Recevez des alertes à 80% et 100% de votre plafond. Indicateurs visuels vert/orange/rouge.</div>
    </div>
    <div class="feature-card">
        <span class="feature-icon">🔒</span>
        <div class="feature-title">Sécurité avancée</div>
        <div class="feature-desc">Protection CSRF, mots de passe hashés, contrôle d'accès par rôle, sessions sécurisées.</div>
    </div>
</div>

<div class="landing-footer">
    BudgetCollab v1.0 — Application de gestion budgétaire collaborative
</div>

<script>
const t = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', t);
</script>
</body>
</html>
