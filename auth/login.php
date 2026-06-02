<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirige si déjà connecté
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email    = sanitizeString($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (!isValidEmail($email)) {
        $error = 'Adresse email invalide.';
    } else {
        $userObj = new User();
        $result  = $userObj->authenticate($email, $password);

        if ($result === false) {
            $error = 'Email ou mot de passe incorrect.';
        } elseif (isset($result['error'])) {
            $error = $result['error'];
        } else {
            // Session sécurisée
            session_regenerate_id(true);
            $_SESSION['user_id']   = $result['id'];
            $_SESSION['user_nom']  = $result['nom'];
            $_SESSION['user_role'] = $result['role'];
            $_SESSION['user_email']= $result['email'];

            $redirect = $_GET['redirect'] ?? BASE_URL . 'pages/dashboard.php';
            header('Location: ' . $redirect);
            exit;
        }
    }
}

$pageTitle = 'Connexion';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — BudgetCollab</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <span class="auth-logo-icon">💰</span>
            <span class="auth-logo-name">BudgetCollab</span>
            <span class="auth-logo-sub">Gestion collaborative de budget</span>
        </div>

        <h1 class="auth-title">Connexion</h1>
        <p class="auth-subtitle">Accédez à votre espace personnel</p>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <span class="alert-icon">✘</span>
            <?= e($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="" data-validate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="email">Adresse email</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="votre@email.com"
                       value="<?= e($_POST['email'] ?? '') ?>"
                       data-rule="required|email" data-label="L'email"
                       autocomplete="email" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="••••••••"
                       data-rule="required" data-label="Le mot de passe"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary w-100" style="justify-content:center;margin-top:8px;">
                Se connecter
            </button>
        </form>

        <div class="auth-footer">
            Pas encore de compte ?
            <a href="<?= BASE_URL ?>auth/register.php">S'inscrire</a>
        </div>

        <div style="margin-top:16px;padding:12px;background:var(--surface2);border-radius:8px;font-size:.78rem;color:var(--text-muted);">
            <strong>Comptes de test :</strong><br>
            Admin : admin@budget.com / Admin123!<br>
            User  : user1@budget.com / User123!
        </div>
    </div>
</div>
<script>
// Thème rapide
const t = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', t);
</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
