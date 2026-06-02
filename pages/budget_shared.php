<?php
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle = 'Budgets partagés';
$uid       = currentUserId();
$bObj      = new Budget();
$txObj     = new Transaction();
$extraJs   = 'charts.js';

// Budgets partagés auxquels l'utilisateur participe
$budgets = array_filter($bObj->getForUser($uid), fn($b) => $b['is_shared']);

$selectedId = (int)($_GET['id'] ?? 0);
$selected   = null;
$members    = [];
$catLimits  = [];
$txList     = [];
$catConso   = [];
$conso      = 0;

if ($selectedId && $bObj->isMember($selectedId, $uid)) {
    $selected  = $bObj->findById($selectedId);
    $members   = $bObj->getMembers($selectedId);
    $catLimits = $bObj->getCategoryLimits($selectedId);
    $txList    = $txObj->getForBudget($selectedId, 50);
    $conso     = $txObj->getConsommationBudget($selectedId);
    $catConso  = $txObj->getConsommationParCategorie($selectedId);

    // Pie données
    $pieLabels = array_column($catConso, 'nom');
    $pieValues = array_map('floatval', array_column($catConso, 'total'));
    $pieColors = array_column($catConso, 'couleur');
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="section-header">
    <div>
        <div class="section-title">Budgets partagés</div>
        <div class="section-subtitle">Suivez vos budgets collaboratifs</div>
    </div>
    <a href="<?= BASE_URL ?>pages/budgets.php?action=add" class="btn btn-primary">+ Créer un budget partagé</a>
</div>

<?php if (empty($budgets)): ?>
<div class="card"><div class="card-body">
    <div class="empty-state">
        <span class="empty-state-icon">👥</span>
        <h3>Aucun budget partagé</h3>
        <p>Créez un budget partagé ou attendez d'être invité par un autre utilisateur.</p>
        <a href="<?= BASE_URL ?>pages/budgets.php?action=add" class="btn btn-primary mt-2">Créer un budget partagé</a>
    </div>
</div></div>
<?php else: ?>

<div class="grid-2">
    <!-- Liste des budgets partagés -->
    <div>
        <div class="card">
            <div class="card-header"><span class="card-title">Mes budgets partagés</span></div>
            <div class="card-body" style="padding:0;">
                <?php foreach ($budgets as $b):
                    $c  = $txObj->getConsommationBudget((int)$b['id']);
                    $p  = pct($c, (float)$b['plafond_global']);
                    $cl = budgetStatusClass($p);
                ?>
                <a href="?id=<?= $b['id'] ?>"
                   style="display:block;padding:14px 18px;border-bottom:1px solid var(--border);
                          text-decoration:none;transition:background var(--transition);
                          background:<?= $selectedId==$b['id'] ? 'var(--primary-light)' : 'transparent' ?>;">
                    <div class="d-flex align-center gap-1">
                        <div style="flex:1;">
                            <div class="fw-bold" style="color:var(--text);"><?= e($b['nom']) ?></div>
                            <div class="text-muted" style="font-size:.78rem;">
                                Par <?= e($b['createur_nom']) ?> •
                                <?= dateFR($b['date_debut']) ?> – <?= dateFR($b['date_fin']) ?>
                            </div>
                        </div>
                        <span class="badge badge-<?= $cl ?>"><?= $p ?>%</span>
                    </div>
                    <div class="progress mt-1" style="height:5px;">
                        <div class="progress-bar <?= $cl ?>" style="width:<?= min($p,100) ?>%"></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Détail du budget sélectionné -->
    <div>
        <?php if ($selected): ?>

        <div class="card mb-3">
            <div class="card-header">
                <div>
                    <div class="card-title"><?= e($selected['nom']) ?></div>
                    <div class="text-muted" style="font-size:.8rem;">
                        <?= ucfirst($selected['periode']) ?> •
                        <?= dateFR($selected['date_debut']) ?> → <?= dateFR($selected['date_fin']) ?>
                    </div>
                </div>
                <?php if ($bObj->getMemberRole($selectedId, $uid) === 'owner'): ?>
                <a href="<?= BASE_URL ?>pages/budgets.php?action=view&id=<?= $selectedId ?>" class="btn btn-ghost btn-sm">
                    Gérer →
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php $p = pct($conso, (float)$selected['plafond_global']); $cls = budgetStatusClass($p); ?>
                <div class="budget-progress-labels">
                    <span><?= money($conso) ?> dépensés</span>
                    <span class="text-<?= $cls ?> fw-bold"><?= $p ?>% consommé</span>
                </div>
                <div class="progress" style="height:12px;">
                    <div class="progress-bar <?= $cls ?>" style="width:<?= min($p,100) ?>%"></div>
                </div>
                <div class="d-flex gap-2 mt-2" style="font-size:.82rem;color:var(--text-muted);">
                    <span>Plafond : <?= money((float)$selected['plafond_global']) ?></span>
                    <span>Restant : <strong class="text-success"><?= money(max(0,(float)$selected['plafond_global']-$conso)) ?></strong></span>
                </div>
            </div>
        </div>

        <!-- Membres -->
        <div class="card mb-3">
            <div class="card-header"><span class="card-title">Membres (<?= count($members) ?>)</span></div>
            <div class="card-body">
                <div class="member-list">
                <?php foreach ($members as $m): ?>
                <div class="member-item">
                    <div class="member-avatar"><?= strtoupper(substr($m['nom'],0,1)) ?></div>
                    <div style="flex:1;">
                        <div class="fw-bold" style="font-size:.875rem;"><?= e($m['nom']) ?></div>
                        <div class="text-muted" style="font-size:.75rem;">
                            Rejoint le <?= dateFR($m['joined_at']) ?>
                        </div>
                    </div>
                    <span class="badge badge-<?= $m['role']==='owner'?'admin':'info' ?>"><?= ucfirst($m['role']) ?></span>
                </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Graphique dépenses par catégorie -->
        <?php if (!empty($catConso)): ?>
        <div class="card mb-3">
            <div class="card-header"><span class="card-title">Dépenses par catégorie</span></div>
            <div class="card-body chart-container">
                <canvas id="chartPie"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Par catégorie plafonds -->
        <?php if (!empty($catLimits)): ?>
        <div class="card mb-3">
            <div class="card-header"><span class="card-title">Plafonds catégories</span></div>
            <div class="card-body">
                <?php
                $catConsoMap = [];
                foreach ($catConso as $cc) $catConsoMap[$cc['categorie_id']] = (float)$cc['total'];
                foreach ($catLimits as $cl):
                    $c2  = $catConsoMap[$cl['categorie_id']] ?? 0;
                    $p2  = pct($c2, (float)$cl['plafond']);
                    $cl2 = budgetStatusClass($p2);
                ?>
                <div style="margin-bottom:10px;">
                    <div class="budget-progress-labels">
                        <span><?= e($cl['icone']) ?> <?= e($cl['nom']) ?></span>
                        <span class="text-<?= $cl2 ?>"><?= money($c2) ?> / <?= money((float)$cl['plafond']) ?></span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar <?= $cl2 ?>" style="width:<?= min($p2,100) ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Dernières transactions -->
        <div class="card">
            <div class="card-header"><span class="card-title">Transactions (<?= count($txList) ?>)</span></div>
            <?php if (empty($txList)): ?>
            <div class="card-body"><div class="empty-state"><p>Aucune transaction.</p></div></div>
            <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Date</th><th>Membre</th><th>Description</th><th>Catégorie</th><th class="text-right">Montant</th></tr></thead>
                    <tbody>
                    <?php foreach ($txList as $tx): ?>
                    <tr>
                        <td><?= dateFR($tx['date']) ?></td>
                        <td>
                            <div class="d-flex align-center gap-1">
                                <div class="member-avatar" style="width:24px;height:24px;font-size:.65rem;">
                                    <?= strtoupper(substr($tx['user_nom'],0,1)) ?>
                                </div>
                                <?= e($tx['user_nom']) ?>
                            </div>
                        </td>
                        <td><?= e($tx['description'] ?: '—') ?></td>
                        <td><?= e($tx['icone']??'') ?> <?= e($tx['categorie_nom']??'—') ?></td>
                        <td class="text-right fw-bold text-danger">-<?= money((float)$tx['montant']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <?php else: ?>
        <div class="card"><div class="card-body">
            <div class="empty-state">
                <span class="empty-state-icon">👈</span>
                <p>Sélectionnez un budget partagé pour voir les détails.</p>
            </div>
        </div></div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($catConso)): ?>
<script>
window.chartData = {
  pie: {
    labels: <?= json_encode($pieLabels ?? []) ?>,
    values: <?= json_encode($pieValues ?? []) ?>,
    colors: <?= json_encode(array_map(fn($c) => $c ?: '#2563EB', $pieColors ?? [])) ?>,
  }
};
</script>
<?php endif; ?>

</main></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
