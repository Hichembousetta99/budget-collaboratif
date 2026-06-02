<?php
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'pages/dashboard.php');
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $nom       = sanitizeString($_POST['nom']       ?? '');
    $email     = sanitizeString($_POST['email']     ?? '');
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validation serveur
    if (strlen($nom) < 2)              $errors[] = 'Le nom doit contenir au moins 2 caractères.';
    if (!isValidEmail($email))         $errors[] = 'Adresse email invalide.';
    if (strlen($password) < 8)        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    if ($password !== $password2)     $errors[] = 'Les mots de passe ne correspondent pas.';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'Le mot de passe doit contenir au moins une majuscule.';
    if (!preg_match('/[0-9]/', $password)) $errors[] = 'Le mot de passe doit contenir au moins un chiffre.';

    if (empty($errors)) {
        $userObj = new User();
        if ($userObj->emailExists($email)) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        } else {
            $id = $userObj->create($nom, $email, $password);
            if ($id) {
                $success = true;
            } else {
                $errors[] = 'Une erreur est survenue. Veuillez réessayer.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — BudgetCollab</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card" style="max-width:480px;">
        <div class="auth-logo">
            <span class="auth-logo-icon">💰</span>
            <span class="auth-logo-name">BudgetCollab</span>
            <span class="auth-logo-sub">Créez votre compte</span>
        </div>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <span class="alert-icon">✔</span>
            Votre compte a été créé avec succès !<br>
            Un administrateur doit valider votre compte avant que vous puissiez vous connecter.
        </div>
        <div class="auth-footer">
            <a href="<?= BASE_URL ?>auth/login.php">← Retour à la connexion</a>
        </div>

        <?php else: ?>

        <h1 class="auth-title">Inscription</h1>
        <p class="auth-subtitle">Rejoignez BudgetCollab pour gérer vos finances</p>

        <?php foreach ($errors as $err): ?>
        <div class="alert alert-error">
            <span class="alert-icon">✘</span><?= e($err) ?>
        </div>
        <?php endforeach; ?>

        <form method="POST" action="" data-validate>
            <?= csrfField() ?>

            <div class="form-group">
                <label class="form-label" for="nom">Nom complet</label>
                <input type="text" id="nom" name="nom" class="form-control"
                       placeholder="Marie Dupont"
                       value="<?= e($_POST['nom'] ?? '') ?>"
                       data-rule="required|minlen:2" data-label="Le nom"
                       autocomplete="name" required>
            </div>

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
                       placeholder="Min. 8 caractères, 1 majuscule, 1 chiffre"
                       data-rule="required|minlen:8" data-label="Le mot de passe"
                       autocomplete="new-password" required>
                <span class="form-hint">Au moins 8 caractères, une majuscule et un chiffre</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="password2">Confirmer le mot de passe</label>
                <input type="password" id="password2" name="password2" class="form-control"
                       placeholder="••••••••"
                       data-rule="required|match" data-match="password" data-label="La confirmation"
                       autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-primary w-100" style="justify-content:center;margin-top:8px;">
                Créer mon compte
            </button>
        </form>

        <div class="auth-footer">
            Déjà inscrit ? <a href="<?= BASE_URL ?>auth/login.php">Se connecter</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
const t = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', t);
</script>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
