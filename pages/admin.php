<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pageTitle = 'Administration';
$userObj   = new User();
$txObj     = new Transaction();
$bObj      = new Budget();

$action = $_GET['action'] ?? 'dashboard';
$userId = (int)($_GET['uid'] ?? 0);

// ── Actions POST/GET ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
}

if ($action === 'activate' && $userId) {
    verifyCsrf();
    $userObj->toggleActive($userId);
    flash('success', 'Statut du compte modifié.');
    header('Location: ' . BASE_URL . 'pages/admin.php?action=users');
    exit;
}

if ($action === 'changerole' && $userId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $role = in_array($_POST['role'] ?? '', ['user','admin']) ? $_POST['role'] : 'user';
    if ($userId !== currentUserId()) { // Empêche l'admin de changer son propre rôle
        $userObj->changeRole($userId, $role);
        flash('success', 'Rôle modifié.');
    } else {
        flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
    }
    header('Location: ' . BASE_URL . 'pages/admin.php?action=users');
    exit;
}

if ($action === 'deleteuser' && $userId) {
    verifyCsrf();
    if ($userId !== currentUserId()) {
        $userObj->delete($userId);
        flash('success', 'Utilisateur supprimé.');
    } else {
        flash('error', 'Impossible de supprimer votre propre compte.');
    }
    header('Location: ' . BASE_URL . 'pages/admin.php?action=users');
    exit;
}

// ── Données ───────────────────────────────────────────────
$userStats = $userObj->getStats();
$txStats   = $txObj->getGlobalStats();
$budStats  = $bObj->getStats();
$allUsers  = $userObj->getAll();
$sharedBudgets = $bObj->getAllShared();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="section-header">
    <div>
        <div class="section-title">Administration</div>
        <div class="section-subtitle">Gestion globale de la plateforme</div>
    </div>
    <div class="d-flex gap-1">
        <a href="?action=users"   class="btn btn-<?= $action==='users'   ? 'primary':'ghost' ?>">Utilisateurs</a>
        <a href="?action=budgets" class="btn btn-<?= $action==='budgets' ? 'primary':'ghost' ?>">Budgets partagés</a>
    </div>
</div>

<!-- Stats globales -->
<div class="stats-grid mb-3">
    <div class="stat-card">
        <div class="stat-icon blue">👥</div>
        <div>
            <div class="stat-value"><?= $userStats['total'] ?></div>
            <div class="stat-label">Utilisateurs total</div>
            <div class="stat-change up"><?= $userStats['actifs'] ?> actifs · <?= $userStats['en_attente'] ?> en attente</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">💰</div>
        <div>
            <div class="stat-value"><?= money((float)$txStats['total_revenus']) ?></div>
            <div class="stat-label">Revenus cumulés (tous)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">💸</div>
        <div>
            <div class="stat-value"><?= money((float)$txStats['total_depenses']) ?></div>
            <div class="stat-label">Dépenses cumulées (tous)</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">🎯</div>
        <div>
            <div class="stat-value"><?= $budStats['total'] ?></div>
            <div class="stat-label">Budgets créés</div>
            <div class="stat-change"><?= $budStats['partages'] ?> partagés · <?= $budStats['individuels'] ?> individuels</div>
        </div>
    </div>
</div>

<?php if ($action === 'budgets'): ?>
<!-- ── Budgets partagés ───────────────────────────────── -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Budgets partagés (<?= count($sharedBudgets) ?>)</span>
    </div>
    <?php if (empty($sharedBudgets)): ?>
    <div class="card-body"><div class="empty-state"><span class="empty-state-icon">👥</span><p>Aucun budget partagé.</p></div></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Créateur</th>
                    <th>Période</th>
                    <th>Plafond</th>
                    <th>Membres</th>
                    <th>Dates</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($sharedBudgets as $b): ?>
            <tr>
                <td class="fw-bold"><?= e($b['nom']) ?></td>
                <td><?= e($b['createur_nom']) ?></td>
                <td><span class="badge badge-info"><?= ucfirst($b['periode']) ?></span></td>
                <td><?= money((float)$b['plafond_global']) ?></td>
                <td><?= $b['nb_membres'] ?> membre<?= $b['nb_membres']>1?'s':'' ?></td>
                <td class="text-muted" style="font-size:.82rem;">
                    <?= dateFR($b['date_debut']) ?> → <?= dateFR($b['date_fin']) ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- ── Gestion utilisateurs ───────────────────────────── -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Utilisateurs (<?= count($allUsers) ?>)</span>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Statut</th>
                    <th>Inscrit le</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($allUsers as $u): ?>
            <tr>
                <td>
                    <div class="d-flex align-center gap-1">
                        <div class="user-avatar" style="width:28px;height:28px;font-size:.7rem;">
                            <?= strtoupper(substr($u['nom'], 0, 1)) ?>
                        </div>
                        <?= e($u['nom']) ?>
                    </div>
                </td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <form method="POST" action="?action=changerole&uid=<?= $u['id'] ?>" style="display:inline-flex;gap:4px;">
                        <?= csrfField() ?>
                        <select name="role" class="form-control" style="padding:3px 8px;font-size:.8rem;width:auto;"
                                onchange="this.form.submit()">
                            <option value="user"  <?= $u['role']==='user' ?'selected':'' ?>>Utilisateur</option>
                            <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Admin</option>
                        </select>
                    </form>
                </td>
                <td>
                    <a href="?action=activate&uid=<?= $u['id'] ?>&csrf_token=<?= csrfToken() ?>"
                       class="badge badge-<?= $u['is_active'] ? 'success':'warning' ?>">
                        <?= $u['is_active'] ? '✔ Actif' : '⏳ En attente' ?>
                    </a>
                </td>
                <td class="text-muted" style="font-size:.82rem;"><?= dateFR($u['created_at']) ?></td>
                <td class="text-center">
                    <?php if ($u['id'] != currentUserId()): ?>
                    <a href="?action=deleteuser&uid=<?= $u['id'] ?>&csrf_token=<?= csrfToken() ?>"
                       class="btn btn-ghost btn-sm btn-icon text-danger"
                       data-confirm="Supprimer '<?= e($u['nom']) ?>' et toutes ses données ?"
                       title="Supprimer">🗑️</a>
                    <?php else: ?>
                    <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

</main></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
