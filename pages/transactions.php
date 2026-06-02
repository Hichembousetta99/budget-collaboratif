<?php
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Transactions';
$uid       = currentUserId();
$txObj     = new Transaction();
$catObj    = new Category();
$bObj      = new Budget();

$action = $_GET['action'] ?? 'list';
$txId   = (int)($_GET['id'] ?? 0);

// ── POST : Créer ──────────────────────────────────────────
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $d = [
        'user_id'      => $uid,
        'categorie_id' => (int)($_POST['categorie_id'] ?? 0) ?: null,
        'montant'      => (float)($_POST['montant'] ?? 0),
        'type'         => in_array($_POST['type'] ?? '', ['revenu','depense']) ? $_POST['type'] : 'depense',
        'date'         => sanitizeString($_POST['date'] ?? date('Y-m-d')),
        'description'  => sanitizeString($_POST['description'] ?? ''),
        'budget_id'    => (int)($_POST['budget_id'] ?? 0) ?: null,
    ];
    if (!isValidAmount($d['montant'])) {
        flash('error', 'Montant invalide.');
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['date'])) {
        flash('error', 'Date invalide.');
    } else {
        // Vérifie que le budget appartient à l'utilisateur
        if ($d['budget_id'] && !$bObj->isMember((int)$d['budget_id'], $uid)) {
            $d['budget_id'] = null;
        }
        $id = $txObj->create($d);
        if ($id) {
            // Vérifie les alertes budget
            if ($d['budget_id'] && $d['type'] === 'depense') {
                $budget   = $bObj->findById((int)$d['budget_id']);
                $conso    = $txObj->getConsommationBudget((int)$d['budget_id']);
                $membres  = $bObj->getMembers((int)$d['budget_id']);
                (new Alert())->checkAndGenerate((int)$d['budget_id'], (float)$budget['plafond_global'], $conso, $membres);
            }
            flash('success', 'Transaction ajoutée avec succès.');
        } else {
            flash('error', 'Erreur lors de l\'ajout de la transaction.');
        }
    }
    header('Location: ' . BASE_URL . 'pages/transactions.php');
    exit;
}

// ── POST : Modifier ───────────────────────────────────────
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST' && $txId) {
    verifyCsrf();
    $d = [
        'categorie_id' => (int)($_POST['categorie_id'] ?? 0) ?: null,
        'montant'      => (float)($_POST['montant'] ?? 0),
        'type'         => in_array($_POST['type'] ?? '', ['revenu','depense']) ? $_POST['type'] : 'depense',
        'date'         => sanitizeString($_POST['date'] ?? date('Y-m-d')),
        'description'  => sanitizeString($_POST['description'] ?? ''),
        'budget_id'    => (int)($_POST['budget_id'] ?? 0) ?: null,
    ];
    if ($txObj->update($txId, $uid, $d)) {
        flash('success', 'Transaction modifiée.');
    } else {
        flash('error', 'Modification impossible.');
    }
    header('Location: ' . BASE_URL . 'pages/transactions.php');
    exit;
}

// ── GET : Supprimer ───────────────────────────────────────
if ($action === 'delete' && $txId) {
    verifyCsrf();
    if ($txObj->delete($txId, $uid)) {
        flash('success', 'Transaction supprimée.');
    } else {
        flash('error', 'Suppression impossible.');
    }
    header('Location: ' . BASE_URL . 'pages/transactions.php');
    exit;
}

// ── Données pour affichage ───────────────────────────────
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;

$filters = [
    'type'         => $_GET['type']         ?? '',
    'categorie_id' => (int)($_GET['cat']    ?? 0) ?: null,
    'date_debut'   => $_GET['date_debut']   ?? '',
    'date_fin'     => $_GET['date_fin']     ?? '',
];
$filters = array_filter($filters);

$total        = $txObj->countForUser($uid, $filters);
$transactions = $txObj->getForUser($uid, $filters, $perPage, $offset);
$categories   = $catObj->getAllForUser($uid);
$budgets      = $bObj->getForUser($uid);

// Transaction à éditer
$editTx = ($action === 'edit' && $txId) ? $txObj->findById($txId) : null;

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="section-header">
    <div>
        <div class="section-title">Transactions</div>
        <div class="section-subtitle"><?= $total ?> transaction<?= $total > 1 ? 's' : '' ?> trouvée<?= $total > 1 ? 's' : '' ?></div>
    </div>
    <button class="btn btn-primary" data-modal="modalAddTx">+ Ajouter</button>
</div>

<!-- Filtres -->
<div class="card mb-2">
    <form method="GET" action="" class="filters-bar">
        <input type="hidden" name="action" value="list">

        <div class="form-group">
            <label class="form-label">Type</label>
            <select name="type" class="form-control" onchange="this.form.submit()">
                <option value="">Tous</option>
                <option value="revenu"  <?= ($_GET['type']??'')==='revenu'  ? 'selected':'' ?>>Revenus</option>
                <option value="depense" <?= ($_GET['type']??'')==='depense' ? 'selected':'' ?>>Dépenses</option>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Catégorie</label>
            <select name="cat" class="form-control" onchange="this.form.submit()">
                <option value="">Toutes</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ($_GET['cat']??0)==$c['id'] ? 'selected':'' ?>>
                    <?= e($c['icone']) ?> <?= e($c['nom']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label class="form-label">Du</label>
            <input type="date" name="date_debut" class="form-control"
                   value="<?= e($_GET['date_debut'] ?? '') ?>" onchange="this.form.submit()">
        </div>

        <div class="form-group">
            <label class="form-label">Au</label>
            <input type="date" name="date_fin" class="form-control"
                   value="<?= e($_GET['date_fin'] ?? '') ?>" onchange="this.form.submit()">
        </div>

        <?php if (!empty(array_filter($filters))): ?>
        <div class="form-group">
            <label class="form-label">&nbsp;</label>
            <a href="<?= BASE_URL ?>pages/transactions.php" class="btn btn-ghost">Effacer</a>
        </div>
        <?php endif; ?>
    </form>
</div>

<!-- Liste transactions -->
<div class="card">
    <?php if (empty($transactions)): ?>
    <div class="card-body">
        <div class="empty-state">
            <span class="empty-state-icon">💳</span>
            <h3>Aucune transaction</h3>
            <p>Ajoutez votre première transaction pour commencer le suivi.</p>
            <button class="btn btn-primary mt-2" data-modal="modalAddTx">+ Ajouter une transaction</button>
        </div>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Catégorie</th>
                    <th>Budget</th>
                    <th>Type</th>
                    <th class="text-right">Montant</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($transactions as $tx): ?>
            <tr>
                <td><?= dateFR($tx['date']) ?></td>
                <td><?= e($tx['description'] ?: '—') ?></td>
                <td>
                    <?php if ($tx['categorie_nom']): ?>
                    <span style="font-size:.9rem;"><?= e($tx['icone']) ?></span>
                    <?= e($tx['categorie_nom']) ?>
                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                </td>
                <td>
                    <?php if ($tx['budget_id']): ?>
                    <a href="<?= BASE_URL ?>pages/budgets.php?id=<?= $tx['budget_id'] ?>" class="text-muted" style="font-size:.82rem;">
                        🎯 Budget #<?= $tx['budget_id'] ?>
                    </a>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $tx['type'] ?>"><?= $tx['type'] === 'revenu' ? '↑ Revenu' : '↓ Dépense' ?></span></td>
                <td class="text-right fw-bold <?= $tx['type'] === 'revenu' ? 'text-success' : 'text-danger' ?>">
                    <?= $tx['type'] === 'revenu' ? '+' : '-' ?><?= money((float)$tx['montant']) ?>
                </td>
                <td class="text-center">
                    <div class="d-flex gap-1" style="justify-content:center;">
                        <a href="?action=edit&id=<?= $tx['id'] ?>" class="btn btn-ghost btn-sm btn-icon" title="Modifier">✏️</a>
                        <a href="?action=delete&id=<?= $tx['id'] ?>&csrf_token=<?= csrfToken() ?>"
                           class="btn btn-ghost btn-sm btn-icon text-danger"
                           data-confirm="Supprimer cette transaction ?" title="Supprimer">🗑️</a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination($total, $perPage, $page, BASE_URL . 'pages/transactions.php?' . http_build_query($filters)) ?>
    <?php endif; ?>
</div>

<!-- ── Modal : Ajouter transaction ─────────────────────── -->
<div class="modal-backdrop" id="modalAddTx">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Nouvelle transaction</span>
            <button class="modal-close" data-modal-close>×</button>
        </div>
        <form method="POST" action="?action=add" data-validate>
            <?= csrfField() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Type *</label>
                        <select name="type" id="transaction_type" class="form-control" required>
                            <option value="depense">💸 Dépense</option>
                            <option value="revenu">💰 Revenu</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Montant (€) *</label>
                        <input type="number" name="montant" class="form-control" step="0.01" min="0.01"
                               placeholder="0,00" data-rule="required|positive" data-label="Le montant" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date *</label>
                        <input type="date" name="date" class="form-control"
                               value="<?= date('Y-m-d') ?>"
                               data-rule="required" data-label="La date" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catégorie</label>
                        <select name="categorie_id" id="categorie_id" class="form-control">
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" data-type="<?= $c['type'] ?>">
                                <?= e($c['icone']) ?> <?= e($c['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control" placeholder="Ex: Courses Carrefour" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label">Budget associé</label>
                    <select name="budget_id" class="form-control">
                        <option value="">— Aucun budget —</option>
                        <?php foreach ($budgets as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= e($b['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal : Modifier transaction ─────────────────────── -->
<?php if ($editTx): ?>
<div class="modal-backdrop open" id="modalEditTx">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Modifier la transaction</span>
            <a href="<?= BASE_URL ?>pages/transactions.php" class="modal-close">×</a>
        </div>
        <form method="POST" action="?action=edit&id=<?= $editTx['id'] ?>" data-validate>
            <?= csrfField() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-control" required>
                            <option value="depense" <?= $editTx['type']==='depense'?'selected':'' ?>>💸 Dépense</option>
                            <option value="revenu"  <?= $editTx['type']==='revenu' ?'selected':'' ?>>💰 Revenu</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Montant (€) *</label>
                        <input type="number" name="montant" class="form-control" step="0.01" min="0.01"
                               value="<?= e($editTx['montant']) ?>"
                               data-rule="required|positive" data-label="Le montant" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date *</label>
                        <input type="date" name="date" class="form-control"
                               value="<?= e($editTx['date']) ?>"
                               data-rule="required" data-label="La date" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catégorie</label>
                        <select name="categorie_id" class="form-control">
                            <option value="">— Sélectionner —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $editTx['categorie_id']==$c['id']?'selected':'' ?>>
                                <?= e($c['icone']) ?> <?= e($c['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control"
                           value="<?= e($editTx['description']) ?>" maxlength="255">
                </div>
                <div class="form-group">
                    <label class="form-label">Budget associé</label>
                    <select name="budget_id" class="form-control">
                        <option value="">— Aucun budget —</option>
                        <?php foreach ($budgets as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $editTx['budget_id']==$b['id']?'selected':'' ?>>
                            <?= e($b['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= BASE_URL ?>pages/transactions.php" class="btn btn-ghost">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

</main></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
