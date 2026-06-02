<?php
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Budgets';
$uid       = currentUserId();
$bObj      = new Budget();
$txObj     = new Transaction();
$catObj    = new Category();
$userObj   = new User();

$action   = $_GET['action'] ?? 'list';
$budgetId = (int)($_GET['id'] ?? 0);

// ── POST : Créer budget ───────────────────────────────────
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $d = [
        'nom'           => sanitizeString($_POST['nom'] ?? ''),
        'periode'       => in_array($_POST['periode'] ?? '', ['mensuel','hebdo','custom']) ? $_POST['periode'] : 'mensuel',
        'plafond_global'=> (float)($_POST['plafond_global'] ?? 0),
        'date_debut'    => sanitizeString($_POST['date_debut'] ?? ''),
        'date_fin'      => sanitizeString($_POST['date_fin']   ?? ''),
        'is_shared'     => isset($_POST['is_shared']) ? 1 : 0,
        'description'   => sanitizeString($_POST['description'] ?? ''),
        'created_by'    => $uid,
    ];
    if (!$d['nom'])                      { flash('error', 'Nom du budget requis.'); }
    elseif ($d['plafond_global'] <= 0)   { flash('error', 'Plafond invalide.'); }
    elseif (!$d['date_debut'] || !$d['date_fin']) { flash('error', 'Dates requises.'); }
    else {
        $id = $bObj->create($d);
        if ($id) {
            // Plafonds catégories
            $catIds   = $_POST['cat_id']     ?? [];
            $plafonds = $_POST['cat_plafond'] ?? [];
            foreach ($catIds as $i => $cid) {
                if ($cid && isset($plafonds[$i]) && (float)$plafonds[$i] > 0) {
                    $bObj->setCategoryLimit($id, (int)$cid, (float)$plafonds[$i]);
                }
            }
            flash('success', 'Budget créé avec succès.');
        } else {
            flash('error', 'Erreur lors de la création.');
        }
    }
    header('Location: ' . BASE_URL . 'pages/budgets.php');
    exit;
}

// ── POST : Modifier budget ────────────────────────────────
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST' && $budgetId) {
    verifyCsrf();
    $d = [
        'nom'           => sanitizeString($_POST['nom'] ?? ''),
        'periode'       => in_array($_POST['periode'] ?? '', ['mensuel','hebdo','custom']) ? $_POST['periode'] : 'mensuel',
        'plafond_global'=> (float)($_POST['plafond_global'] ?? 0),
        'date_debut'    => sanitizeString($_POST['date_debut'] ?? ''),
        'date_fin'      => sanitizeString($_POST['date_fin']   ?? ''),
        'is_shared'     => isset($_POST['is_shared']) ? 1 : 0,
        'description'   => sanitizeString($_POST['description'] ?? ''),
    ];
    if ($bObj->update($budgetId, $uid, $d)) {
        flash('success', 'Budget modifié.');
    } else {
        flash('error', 'Modification impossible.');
    }
    header('Location: ' . BASE_URL . 'pages/budgets.php');
    exit;
}

// ── GET : Supprimer ───────────────────────────────────────
if ($action === 'delete' && $budgetId) {
    verifyCsrf();
    if ($bObj->delete($budgetId, $uid)) {
        flash('success', 'Budget supprimé.');
    } else {
        flash('error', 'Impossible de supprimer ce budget (vérifiez que vous en êtes le créateur).');
    }
    header('Location: ' . BASE_URL . 'pages/budgets.php');
    exit;
}

// ── GET : Retirer membre ──────────────────────────────────
if ($action === 'removemember' && $budgetId) {
    verifyCsrf();
    $memberId = (int)($_GET['uid'] ?? 0);
    if ($memberId && $bObj->getMemberRole($budgetId, $uid) === 'owner') {
        $bObj->removeMember($budgetId, $memberId);
        flash('success', 'Membre retiré du budget.');
    } else {
        flash('error', 'Action non autorisée.');
    }
    header('Location: ' . BASE_URL . 'pages/budgets.php?action=view&id=' . $budgetId);
    exit;
}

// ── POST : Ajouter membre ─────────────────────────────────
if ($action === 'invite' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $bid    = (int)($_POST['budget_id'] ?? 0);
    $memberId = (int)($_POST['user_id'] ?? 0);
    $role   = in_array($_POST['role'] ?? '', ['member','viewer']) ? $_POST['role'] : 'member';

    if ($bid && $memberId && $bObj->getMemberRole($bid, $uid) === 'owner') {
        if ($bObj->addMember($bid, $memberId, $role)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Membre ajouté avec succès.']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Erreur ou membre déjà présent.']);
        }
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Action non autorisée.']);
    }
    exit;
}

// ── Données affichage ─────────────────────────────────────
$budgets    = $bObj->getForUser($uid);
$categories = $catObj->getAllForUser($uid);
$users      = $userObj->getActiveUsers($uid);
$editBudget = ($action === 'edit' && $budgetId) ? $bObj->findById($budgetId) : null;

// Vue détail
$viewBudget = null;
$viewMembers = [];
$viewCatLimits = [];
$viewTx = [];
if ($action === 'view' && $budgetId && $bObj->isMember($budgetId, $uid)) {
    $viewBudget    = $bObj->findById($budgetId);
    $viewMembers   = $bObj->getMembers($budgetId);
    $viewCatLimits = $bObj->getCategoryLimits($budgetId);
    $viewTx        = $txObj->getForBudget($budgetId);
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<?php if ($viewBudget): ?>
<!-- ── Vue détail budget ──────────────────────────────── -->
<div class="section-header">
    <div>
        <a href="<?= BASE_URL ?>pages/budgets.php" class="btn btn-ghost btn-sm mb-1">← Retour</a>
        <div class="section-title"><?= e($viewBudget['nom']) ?></div>
        <div class="section-subtitle">
            <?= dateFR($viewBudget['date_debut']) ?> – <?= dateFR($viewBudget['date_fin']) ?>
            <?php if ($viewBudget['is_shared']): ?>
            <span class="badge badge-info">Partagé</span>
            <?php endif; ?>
        </div>
    </div>
    <?php
    $role = $bObj->getMemberRole($budgetId, $uid);
    $conso = $txObj->getConsommationBudget($budgetId);
    $p = pct($conso, (float)$viewBudget['plafond_global']);
    ?>
    <div class="d-flex gap-1">
        <?php if ($role === 'owner'): ?>
        <button class="btn btn-ghost btn-sm" data-modal="modalInvite">👥 Inviter</button>
        <a href="?action=edit&id=<?= $budgetId ?>" class="btn btn-ghost btn-sm">✏️ Modifier</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>pages/transactions.php?action=add" class="btn btn-primary btn-sm">+ Transaction</a>
    </div>
</div>

<!-- Stats budget -->
<div class="stats-grid mb-3">
    <div class="stat-card">
        <div class="stat-icon blue">🎯</div>
        <div>
            <div class="stat-value"><?= money((float)$viewBudget['plafond_global']) ?></div>
            <div class="stat-label">Plafond global</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">💸</div>
        <div>
            <div class="stat-value text-danger"><?= money($conso) ?></div>
            <div class="stat-label">Dépenses totales</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">💰</div>
        <div>
            <div class="stat-value text-success"><?= money(max(0, (float)$viewBudget['plafond_global'] - $conso)) ?></div>
            <div class="stat-label">Restant</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">📊</div>
        <div>
            <div class="stat-value text-<?= budgetStatusClass($p) ?>"><?= $p ?>%</div>
            <div class="stat-label">Consommé</div>
        </div>
    </div>
</div>

<div class="grid-2 mb-3">
    <!-- Barre de progression globale -->
    <div class="card">
        <div class="card-header"><span class="card-title">Progression globale</span></div>
        <div class="card-body">
            <div class="budget-progress-labels">
                <span>Consommation</span>
                <span class="text-<?= budgetStatusClass($p) ?> fw-bold"><?= $p ?>%</span>
            </div>
            <div class="progress" style="height:16px;">
                <div class="progress-bar <?= budgetStatusClass($p) ?>" style="width:<?= min($p,100) ?>%"></div>
            </div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:6px;">
                <?= money($conso) ?> dépensés sur <?= money((float)$viewBudget['plafond_global']) ?>
            </div>

            <?php if (!empty($viewCatLimits)):
                $catConso = $txObj->getConsommationParCategorie($budgetId);
                $catConsoMap = [];
                foreach ($catConso as $cc) $catConsoMap[$cc['categorie_id']] = $cc['total'];
            ?>
            <hr style="margin:16px 0;border-color:var(--border);">
            <div class="card-title mb-2">Par catégorie</div>
            <?php foreach ($viewCatLimits as $cl):
                $c2 = (float)($catConsoMap[$cl['categorie_id']] ?? 0);
                $p2 = pct($c2, (float)$cl['plafond']);
                $cls2 = budgetStatusClass($p2);
            ?>
            <div style="margin-bottom:10px;">
                <div class="budget-progress-labels">
                    <span><?= e($cl['icone']) ?> <?= e($cl['nom']) ?></span>
                    <span class="text-<?= $cls2 ?>"><?= money($c2) ?> / <?= money((float)$cl['plafond']) ?></span>
                </div>
                <div class="progress">
                    <div class="progress-bar <?= $cls2 ?>" style="width:<?= min($p2,100) ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Membres -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Membres (<?= count($viewMembers) ?>)</span>
        </div>
        <div class="card-body">
            <div class="member-list">
            <?php foreach ($viewMembers as $m): ?>
            <div class="member-item">
                <div class="member-avatar"><?= strtoupper(substr($m['nom'], 0, 1)) ?></div>
                <div style="flex:1;">
                    <div class="fw-bold" style="font-size:.875rem;"><?= e($m['nom']) ?></div>
                    <div class="text-muted" style="font-size:.75rem;"><?= e($m['email']) ?></div>
                </div>
                <span class="badge badge-<?= $m['role']==='owner' ? 'admin' : 'info' ?>">
                    <?= ucfirst($m['role']) ?>
                </span>
                <?php if ($role === 'owner' && $m['id'] != $uid): ?>
                <a href="?action=removemember&id=<?= $budgetId ?>&uid=<?= $m['id'] ?>&csrf_token=<?= csrfToken() ?>"
                   class="btn btn-ghost btn-sm btn-icon text-danger"
                   data-confirm="Retirer ce membre ?">✕</a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Transactions du budget -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Transactions liées (<?= count($viewTx) ?>)</span>
    </div>
    <?php if (empty($viewTx)): ?>
    <div class="card-body"><div class="empty-state"><span class="empty-state-icon">💳</span><p>Aucune transaction liée.</p></div></div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>Date</th><th>Membre</th><th>Description</th><th>Catégorie</th><th class="text-right">Montant</th></tr></thead>
            <tbody>
            <?php foreach ($viewTx as $tx): ?>
            <tr>
                <td><?= dateFR($tx['date']) ?></td>
                <td><?= e($tx['user_nom']) ?></td>
                <td><?= e($tx['description'] ?: '—') ?></td>
                <td><?= e($tx['icone'] ?? '') ?> <?= e($tx['categorie_nom'] ?? '—') ?></td>
                <td class="text-right fw-bold text-danger">-<?= money((float)$tx['montant']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- ── Liste des budgets ───────────────────────────────── -->
<div class="section-header">
    <div>
        <div class="section-title">Mes budgets</div>
        <div class="section-subtitle"><?= count($budgets) ?> budget<?= count($budgets)>1?'s':'' ?></div>
    </div>
    <button class="btn btn-primary" data-modal="modalAddBudget">+ Créer un budget</button>
</div>

<?php if (empty($budgets)): ?>
<div class="card"><div class="card-body">
<div class="empty-state">
    <span class="empty-state-icon">🎯</span>
    <h3>Aucun budget</h3>
    <p>Créez votre premier budget pour suivre vos dépenses.</p>
    <button class="btn btn-primary mt-2" data-modal="modalAddBudget">+ Créer un budget</button>
</div>
</div></div>
<?php else: ?>
<div class="grid-3" style="grid-template-columns:repeat(auto-fill,minmax(300px,1fr));">
<?php foreach ($budgets as $b):
    $conso  = $txObj->getConsommationBudget((int)$b['id']);
    $p      = pct($conso, (float)$b['plafond_global']);
    $cls    = budgetStatusClass($p);
    $restant= max(0, (float)$b['plafond_global'] - $conso);
    $role   = $b['membre_role'];
?>
<div class="card" style="display:flex;flex-direction:column;">
    <div class="card-header">
        <div>
            <div class="card-title"><?= e($b['nom']) ?></div>
            <div style="font-size:.75rem;color:var(--text-muted);">
                <?= ucfirst($b['periode']) ?> •
                <?= dateFR($b['date_debut']) ?> – <?= dateFR($b['date_fin']) ?>
            </div>
        </div>
        <div class="d-flex gap-1 align-center">
            <?php if ($b['is_shared']): ?><span class="badge badge-info">Partagé</span><?php endif; ?>
            <span class="badge badge-<?= $cls ?> text-<?= $cls ?>"><?= $p ?>%</span>
        </div>
    </div>
    <div class="card-body" style="flex:1;">
        <div class="budget-progress-labels">
            <span><?= money($conso) ?> dépensés</span>
            <span><?= money((float)$b['plafond_global']) ?> plafond</span>
        </div>
        <div class="progress">
            <div class="progress-bar <?= $cls ?>" style="width:<?= min($p,100) ?>%"></div>
        </div>
        <div style="font-size:.78rem;color:var(--text-muted);margin-top:6px;">
            💰 <?= money($restant) ?> restant
            <?php if ($b['is_shared']): ?>
            • Par <?= e($b['createur_nom']) ?>
            <?php endif; ?>
        </div>
        <?php if ($b['description']): ?>
        <div style="font-size:.8rem;color:var(--text-muted);margin-top:6px;"><?= e($b['description']) ?></div>
        <?php endif; ?>
    </div>
    <div class="card-header" style="border-top:1px solid var(--border);border-bottom:none;padding:10px 16px;">
        <a href="?action=view&id=<?= $b['id'] ?>" class="btn btn-ghost btn-sm">👁 Voir</a>
        <div class="d-flex gap-1">
            <?php if ($role === 'owner'): ?>
            <a href="?action=edit&id=<?= $b['id'] ?>" class="btn btn-ghost btn-sm">✏️</a>
            <a href="?action=delete&id=<?= $b['id'] ?>&csrf_token=<?= csrfToken() ?>"
               class="btn btn-ghost btn-sm text-danger"
               data-confirm="Supprimer ce budget ? Toutes les associations seront perdues.">🗑️</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- ── Modal : Créer budget ─────────────────────────────── -->
<div class="modal-backdrop" id="modalAddBudget">
    <div class="modal" style="max-width:600px;">
        <div class="modal-header">
            <span class="modal-title">Nouveau budget</span>
            <button class="modal-close" data-modal-close>×</button>
        </div>
        <form method="POST" action="?action=add" data-validate>
            <?= csrfField() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nom du budget *</label>
                    <input type="text" name="nom" class="form-control" placeholder="Budget Janvier 2026"
                           data-rule="required|minlen:2" data-label="Le nom" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Période</label>
                        <select name="periode" class="form-control">
                            <option value="mensuel">Mensuel</option>
                            <option value="hebdo">Hebdomadaire</option>
                            <option value="custom">Personnalisée</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Plafond global (€) *</label>
                        <input type="number" name="plafond_global" id="plafond_global"
                               class="form-control" step="0.01" min="1"
                               placeholder="2000" data-rule="required|positive" data-label="Le plafond" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date début *</label>
                        <input type="date" name="date_debut" class="form-control"
                               value="<?= date('Y-m-01') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date fin *</label>
                        <input type="date" name="date_fin" class="form-control"
                               value="<?= date('Y-m-t') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Description optionnelle..."></textarea>
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_shared" value="1"> Budget partagé (collaboratif)
                    </label>
                </div>

                <!-- Plafonds catégories -->
                <div style="border-top:1px solid var(--border);padding-top:14px;margin-top:4px;">
                    <div class="d-flex align-center gap-1 mb-2">
                        <span class="fw-bold" style="font-size:.875rem;">Plafonds par catégorie</span>
                        <span class="text-muted" style="font-size:.78rem;">(optionnel)</span>
                        <span style="margin-left:auto;font-size:.82rem;">
                            Restant : <strong id="budget_remaining">—</strong>
                        </span>
                    </div>
                    <div id="catLimitsContainer"></div>
                    <button type="button" id="addCatLimit" class="btn btn-ghost btn-sm">+ Ajouter une catégorie</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Créer le budget</button>
            </div>
        </form>
    </div>
</div>

<!-- Template ligne catégorie -->
<template id="catLimitTemplate">
    <div class="cat-limit-row d-flex gap-1 align-center mb-1">
        <select name="cat_id[]" class="form-control">
            <option value="">— Catégorie —</option>
            <?php foreach ($categories as $c): ?>
            <?php if ($c['type'] === 'depense' || $c['type'] === 'both'): ?>
            <option value="<?= $c['id'] ?>"><?= e($c['icone']) ?> <?= e($c['nom']) ?></option>
            <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <input type="number" name="cat_plafond[]" class="form-control cat-plafond-input"
               placeholder="Plafond €" step="0.01" min="0" style="max-width:120px;">
        <button type="button" class="btn btn-ghost btn-sm btn-icon remove-cat-limit text-danger">✕</button>
    </div>
</template>

<!-- Modal inviter membre -->
<div class="modal-backdrop" id="modalInvite">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <span class="modal-title">Inviter un membre</span>
            <button class="modal-close" data-modal-close>×</button>
        </div>
        <form id="inviteForm" method="POST" action="<?= BASE_URL ?>pages/budgets.php?action=invite">
            <?= csrfField() ?>
            <input type="hidden" name="budget_id" value="<?= $viewBudget ? $viewBudget['id'] : '' ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Utilisateur</label>
                    <select name="user_id" class="form-control" required>
                        <option value="">— Sélectionner —</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= e($u['nom']) ?> (<?= e($u['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Rôle</label>
                    <select name="role" class="form-control">
                        <option value="member">Membre (peut ajouter des transactions)</option>
                        <option value="viewer">Lecteur (consultation uniquement)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Inviter</button>
            </div>
        </form>
    </div>
</div>

<?php if ($editBudget): ?>
<div class="modal-backdrop open" id="modalEditBudget">
    <div class="modal" style="max-width:500px;">
        <div class="modal-header">
            <span class="modal-title">Modifier le budget</span>
            <a href="<?= BASE_URL ?>pages/budgets.php" class="modal-close">×</a>
        </div>
        <form method="POST" action="?action=edit&id=<?= $editBudget['id'] ?>">
            <?= csrfField() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control" value="<?= e($editBudget['nom']) ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Période</label>
                        <select name="periode" class="form-control">
                            <?php foreach (['mensuel','hebdo','custom'] as $p): ?>
                            <option value="<?= $p ?>" <?= $editBudget['periode']===$p?'selected':'' ?>><?= ucfirst($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Plafond (€) *</label>
                        <input type="number" name="plafond_global" class="form-control" step="0.01" min="1"
                               value="<?= e($editBudget['plafond_global']) ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date début</label>
                        <input type="date" name="date_debut" class="form-control" value="<?= e($editBudget['date_debut']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date fin</label>
                        <input type="date" name="date_fin" class="form-control" value="<?= e($editBudget['date_fin']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <textarea name="description" class="form-control" rows="2"><?= e($editBudget['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_shared" value="1" <?= $editBudget['is_shared']?'checked':'' ?>>
                        Budget partagé
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= BASE_URL ?>pages/budgets.php" class="btn btn-ghost">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

</main></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
