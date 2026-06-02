<?php
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Mon profil';
$uid       = currentUserId();
$userObj   = new User();
$aObj      = new Alert();

$action = $_POST['action'] ?? '';

// ── Modifier profil ───────────────────────────────────────
if ($action === 'update_profile') {
    verifyCsrf();
    $nom   = sanitizeString($_POST['nom']   ?? '');
    $email = sanitizeString($_POST['email'] ?? '');

    if (strlen($nom) < 2) {
        flash('error', 'Le nom doit contenir au moins 2 caractères.');
    } elseif (!isValidEmail($email)) {
        flash('error', 'Email invalide.');
    } elseif ($userObj->emailExists($email, $uid)) {
        flash('error', 'Cet email est déjà utilisé.');
    } else {
        if ($userObj->update($uid, ['nom' => $nom, 'email' => $email])) {
            $_SESSION['user_nom']   = $nom;
            $_SESSION['user_email'] = $email;
            flash('success', 'Profil mis à jour.');
        } else {
            flash('error', 'Erreur lors de la mise à jour.');
        }
    }
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

// ── Changer mot de passe ──────────────────────────────────
if ($action === 'change_password') {
    verifyCsrf();
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password']     ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $user = $userObj->findById($uid);
    if (!password_verify($current, $user['password_hash'])) {
        flash('error', 'Mot de passe actuel incorrect.');
    } elseif (strlen($new) < 8) {
        flash('error', 'Nouveau mot de passe trop court (min. 8 caractères).');
    } elseif ($new !== $confirm) {
        flash('error', 'Les mots de passe ne correspondent pas.');
    } elseif (!preg_match('/[A-Z]/', $new) || !preg_match('/[0-9]/', $new)) {
        flash('error', 'Le mot de passe doit contenir une majuscule et un chiffre.');
    } else {
        if ($userObj->changePassword($uid, $new)) {
            flash('success', 'Mot de passe modifié avec succès.');
        } else {
            flash('error', 'Erreur lors du changement de mot de passe.');
        }
    }
    header('Location: ' . BASE_URL . 'pages/profile.php');
    exit;
}

// ── Marquer toutes alertes lues ───────────────────────────
if ($action === 'mark_all_read') {
    verifyCsrf();
    $aObj->markAllRead($uid);
    flash('success', 'Toutes les alertes marquées comme lues.');
    header('Location: ' . BASE_URL . 'pages/profile.php#alertes');
    exit;
}

$user    = $userObj->findById($uid);
$alertes = $aObj->getAllForUser($uid, 30);
$txObj   = new Transaction();
$debut   = date('Y-m-01');
$fin     = date('Y-m-t');
$revenus   = $txObj->getTotalRevenus($uid, date('Y-01-01'), date('Y-12-31'));
$depenses  = $txObj->getTotalDepenses($uid, date('Y-01-01'), date('Y-12-31'));

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="section-header">
    <div>
        <div class="section-title">Mon profil</div>
        <div class="section-subtitle">Gérez vos informations personnelles</div>
    </div>
</div>

<div class="grid-2 mb-3">
    <!-- Infos profil -->
    <div class="card">
        <div class="card-header"><span class="card-title">Informations personnelles</span></div>
        <div class="card-body">
            <!-- Avatar -->
            <div style="text-align:center;margin-bottom:24px;">
                <div style="width:72px;height:72px;border-radius:50%;background:var(--primary);
                            color:#fff;font-size:1.8rem;font-weight:700;
                            display:flex;align-items:center;justify-content:center;margin:0 auto 8px;">
                    <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                </div>
                <div class="fw-bold"><?= e($user['nom']) ?></div>
                <div class="text-muted" style="font-size:.82rem;"><?= e($user['email']) ?></div>
                <span class="badge badge-<?= isAdmin() ? 'admin' : 'user' ?>"><?= isAdmin() ? 'Administrateur' : 'Utilisateur' ?></span>
            </div>

            <form method="POST" action="" data-validate>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label class="form-label">Nom complet *</label>
                    <input type="text" name="nom" class="form-control"
                           value="<?= e($user['nom']) ?>"
                           data-rule="required|minlen:2" data-label="Le nom" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= e($user['email']) ?>"
                           data-rule="required|email" data-label="L'email" required>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </form>
        </div>
    </div>

    <!-- Changer mot de passe -->
    <div>
        <div class="card mb-3">
            <div class="card-header"><span class="card-title">Changer le mot de passe</span></div>
            <div class="card-body">
                <form method="POST" action="" data-validate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label class="form-label">Mot de passe actuel *</label>
                        <input type="password" name="current_password" class="form-control"
                               data-rule="required" data-label="Le mot de passe actuel"
                               autocomplete="current-password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nouveau mot de passe *</label>
                        <input type="password" name="new_password" class="form-control"
                               data-rule="required|minlen:8" data-label="Le nouveau mot de passe"
                               placeholder="Min. 8 car., 1 majuscule, 1 chiffre"
                               autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirmer *</label>
                        <input type="password" name="confirm_password" class="form-control"
                               data-rule="required|match" data-match="new_password"
                               data-label="La confirmation"
                               autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-warning">Changer le mot de passe</button>
                </form>
            </div>
        </div>

        <!-- Stats annuelles -->
        <div class="card">
            <div class="card-header"><span class="card-title">Statistiques <?= date('Y') ?></span></div>
            <div class="card-body">
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <div class="stat-card" style="padding:12px;gap:10px;">
                        <div class="stat-icon green" style="width:38px;height:38px;font-size:1rem;">💰</div>
                        <div>
                            <div class="stat-value text-success" style="font-size:1.1rem;"><?= money($revenus) ?></div>
                            <div class="stat-label">Revenus <?= date('Y') ?></div>
                        </div>
                    </div>
                    <div class="stat-card" style="padding:12px;gap:10px;">
                        <div class="stat-icon red" style="width:38px;height:38px;font-size:1rem;">💸</div>
                        <div>
                            <div class="stat-value text-danger" style="font-size:1.1rem;"><?= money($depenses) ?></div>
                            <div class="stat-label">Dépenses <?= date('Y') ?></div>
                        </div>
                    </div>
                    <div class="stat-card" style="padding:12px;gap:10px;">
                        <div class="stat-icon <?= ($revenus-$depenses)>=0?'blue':'red' ?>" style="width:38px;height:38px;font-size:1rem;">⚖️</div>
                        <div>
                            <div class="stat-value <?= ($revenus-$depenses)>=0?'text-success':'text-danger' ?>" style="font-size:1.1rem;">
                                <?= money($revenus - $depenses) ?>
                            </div>
                            <div class="stat-label">Épargne <?= date('Y') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alertes -->
<div class="card" id="alertes">
    <div class="card-header">
        <span class="card-title">Alertes (<?= count($alertes) ?>)</span>
        <?php if (!empty($alertes)): ?>
        <form method="POST" action="">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-ghost btn-sm">Tout marquer lu</button>
        </form>
        <?php endif; ?>
    </div>
    <?php if (empty($alertes)): ?>
    <div class="card-body">
        <div class="empty-state">
            <span class="empty-state-icon">🔔</span>
            <h3>Aucune alerte</h3>
            <p>Tout va bien ! Aucun dépassement détecté.</p>
        </div>
    </div>
    <?php else: ?>
    <div class="card-body" style="display:flex;flex-direction:column;gap:8px;">
        <?php foreach ($alertes as $a): ?>
        <div class="alert alert-<?= $a['type']==='danger'?'error':e($a['type']) ?>"
             style="<?= $a['is_read']?'opacity:.6':'' ?>">
            <span class="alert-icon"><?= $a['type']==='danger'?'⚠':($a['type']==='warning'?'⚡':'ℹ') ?></span>
            <div style="flex:1;">
                <strong><?= e($a['budget_nom']) ?></strong> — <?= e($a['message']) ?>
                <div style="font-size:.72rem;margin-top:2px;opacity:.75;"><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></div>
            </div>
            <?php if (!$a['is_read']): ?>
            <span class="badge badge-warning">Nouvelle</span>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

</main></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
