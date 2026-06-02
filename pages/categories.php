<?php
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Catégories';
$uid       = currentUserId();
$catObj    = new Category();

$action = $_GET['action'] ?? 'list';
$catId  = (int)($_GET['id'] ?? 0);

// ── POST : Créer ──────────────────────────────────────────
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $nom     = sanitizeString($_POST['nom']    ?? '');
    $type    = in_array($_POST['type'] ?? '', ['revenu','depense','both']) ? $_POST['type'] : 'both';
    $icone   = sanitizeString($_POST['icone']  ?? '📦');
    $couleur = preg_match('/^#[0-9A-Fa-f]{6}$/', $_POST['couleur'] ?? '') ? $_POST['couleur'] : '#6B7280';

    if (strlen($nom) < 2) {
        flash('error', 'Le nom doit contenir au moins 2 caractères.');
    } else {
        $id = $catObj->create($uid, $nom, $type, $icone, $couleur);
        flash($id ? 'success' : 'error', $id ? 'Catégorie créée.' : 'Erreur lors de la création.');
    }
    header('Location: ' . BASE_URL . 'pages/categories.php');
    exit;
}

// ── POST : Modifier ───────────────────────────────────────
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST' && $catId) {
    verifyCsrf();
    $nom     = sanitizeString($_POST['nom']    ?? '');
    $type    = in_array($_POST['type'] ?? '', ['revenu','depense','both']) ? $_POST['type'] : 'both';
    $icone   = sanitizeString($_POST['icone']  ?? '📦');
    $couleur = preg_match('/^#[0-9A-Fa-f]{6}$/', $_POST['couleur'] ?? '') ? $_POST['couleur'] : '#6B7280';

    $ok = $catObj->update($catId, $uid, $nom, $type, $icone, $couleur);
    flash($ok ? 'success' : 'error', $ok ? 'Catégorie modifiée.' : 'Modification impossible (catégorie par défaut ou non trouvée).');
    header('Location: ' . BASE_URL . 'pages/categories.php');
    exit;
}

// ── GET : Supprimer ───────────────────────────────────────
if ($action === 'delete' && $catId) {
    verifyCsrf();
    $ok = $catObj->delete($catId, $uid);
    flash($ok ? 'success' : 'error', $ok ? 'Catégorie supprimée.' : 'Impossible de supprimer (catégorie par défaut ou non trouvée).');
    header('Location: ' . BASE_URL . 'pages/categories.php');
    exit;
}

$categories = $catObj->getAllForUser($uid);
$editCat    = ($action === 'edit' && $catId) ? $catObj->findById($catId) : null;

// Emojis prédéfinis
$icones = ['🛒','🚗','🏠','💊','🎮','📚','💼','💻','📈','📦',
           '✈️','🎵','🍽️','👕','🏋️','🐾','⚡','📱','🎓','💈'];

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="section-header">
    <div>
        <div class="section-title">Catégories</div>
        <div class="section-subtitle"><?= count($categories) ?> catégorie<?= count($categories)>1?'s':'' ?></div>
    </div>
    <button class="btn btn-primary" data-modal="modalAddCat">+ Nouvelle catégorie</button>
</div>

<div class="card">
    <?php if (empty($categories)): ?>
    <div class="card-body">
        <div class="empty-state">
            <span class="empty-state-icon">🏷️</span>
            <h3>Aucune catégorie</h3>
        </div>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Icône</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Source</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
            <tr>
                <td>
                    <span class="cat-icon" style="background:<?= e($c['couleur']) ?>22;font-size:1.2rem;">
                        <?= e($c['icone']) ?>
                    </span>
                </td>
                <td class="fw-bold">
                    <?= e($c['nom']) ?>
                    <span class="color-swatch" style="background:<?= e($c['couleur']) ?>;"></span>
                </td>
                <td>
                    <span class="badge badge-<?= $c['type']==='revenu' ? 'success' : ($c['type']==='depense'?'danger':'info') ?>">
                        <?= match($c['type']) { 'revenu'=>'Revenu','depense'=>'Dépense',default=>'Les deux' } ?>
                    </span>
                </td>
                <td>
                    <?php if ($c['is_default']): ?>
                    <span class="badge badge-info">Par défaut</span>
                    <?php else: ?>
                    <span class="badge badge-user">Personnelle</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <?php if (!$c['is_default']): ?>
                    <div class="d-flex gap-1" style="justify-content:center;">
                        <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-ghost btn-sm btn-icon" title="Modifier">✏️</a>
                        <a href="?action=delete&id=<?= $c['id'] ?>&csrf_token=<?= csrfToken() ?>"
                           class="btn btn-ghost btn-sm btn-icon text-danger"
                           data-confirm="Supprimer '<?= e($c['nom']) ?>' ? Les transactions liées seront conservées."
                           title="Supprimer">🗑️</a>
                    </div>
                    <?php else: ?>
                    <span class="text-muted" style="font-size:.75rem;">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ── Modal : Ajouter ───────────────────────────────────── -->
<div class="modal-backdrop" id="modalAddCat">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Nouvelle catégorie</span>
            <button class="modal-close" data-modal-close>×</button>
        </div>
        <form method="POST" action="?action=add" data-validate>
            <?= csrfField() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control" placeholder="Ex: Abonnements"
                           data-rule="required|minlen:2" data-label="Le nom" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control">
                            <option value="depense">💸 Dépense</option>
                            <option value="revenu">💰 Revenu</option>
                            <option value="both">Tous</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Couleur</label>
                        <input type="color" name="couleur" class="form-control" value="#2563EB" style="height:40px;padding:4px;">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Icône</label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                        <?php foreach ($icones as $ico): ?>
                        <button type="button" class="btn btn-ghost btn-sm"
                                style="font-size:1.2rem;padding:6px 10px;"
                                onclick="document.getElementById('icone_add').value=this.textContent.trim()">
                            <?= $ico ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="text" name="icone" id="icone_add" class="form-control"
                           placeholder="Emoji ou texte" value="📦" maxlength="8">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-modal-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Créer</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Modal : Modifier ──────────────────────────────────── -->
<?php if ($editCat): ?>
<div class="modal-backdrop open" id="modalEditCat">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Modifier la catégorie</span>
            <a href="<?= BASE_URL ?>pages/categories.php" class="modal-close">×</a>
        </div>
        <form method="POST" action="?action=edit&id=<?= $editCat['id'] ?>" data-validate>
            <?= csrfField() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control"
                           value="<?= e($editCat['nom']) ?>"
                           data-rule="required|minlen:2" data-label="Le nom" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-control">
                            <?php foreach (['depense'=>'💸 Dépense','revenu'=>'💰 Revenu','both'=>'Tous'] as $v=>$l): ?>
                            <option value="<?= $v ?>" <?= $editCat['type']===$v?'selected':'' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Couleur</label>
                        <input type="color" name="couleur" class="form-control"
                               value="<?= e($editCat['couleur']) ?>" style="height:40px;padding:4px;">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Icône</label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                        <?php foreach ($icones as $ico): ?>
                        <button type="button" class="btn btn-ghost btn-sm"
                                style="font-size:1.2rem;padding:6px 10px;"
                                onclick="document.getElementById('icone_edit').value=this.textContent.trim()">
                            <?= $ico ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="text" name="icone" id="icone_edit" class="form-control"
                           value="<?= e($editCat['icone']) ?>" maxlength="8">
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= BASE_URL ?>pages/categories.php" class="btn btn-ghost">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

</main></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
