<?php
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

$pageTitle  = 'Tableau de bord';
$extraJs    = 'charts.js';
$uid        = currentUserId();

$txObj  = new Transaction();
$bObj   = new Budget();
$aObj   = new Alert();

// Période : mois en cours
$debut = date('Y-m-01');
$fin   = date('Y-m-t');

// Agrégats financiers du mois
$totalRevenus  = $txObj->getTotalRevenus($uid, $debut, $fin);
$totalDepenses = $txObj->getTotalDepenses($uid, $debut, $fin);
$solde         = $totalRevenus - $totalDepenses;

// Transactions récentes (10 dernières)
$recentTx = $txObj->getForUser($uid, [], 10);

// Dépenses par catégorie
$depCat = $txObj->getDepensesParCategorie($uid, $debut, $fin);

// Évolution mensuelle 12 mois
$evolution = $txObj->getEvolutionMensuelle($uid);

// Budgets actifs de l'utilisateur
$budgets = $bObj->getForUser($uid);

// Alertes non lues
$alertes = $aObj->getUnreadForUser($uid);

// Données pour Chart.js
$pieLabels  = array_column($depCat, 'nom');
$pieValues  = array_map('floatval', array_column($depCat, 'total'));
$pieColors  = array_column($depCat, 'couleur');

$evoLabels   = array_column($evolution, 'mois');
$evoDepenses = array_map('floatval', array_column($evolution, 'depenses'));
$evoRevenus  = array_map('floatval', array_column($evolution, 'revenus'));

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<!-- ── Stats ──────────────────────────────────────────── -->
<div class="section-header">
    <div>
        <div class="section-title">Tableau de bord</div>
        <div class="section-subtitle">
            Vue d'ensemble — <?= date('F Y', strtotime($debut)) ?>
        </div>
    </div>
    <a href="<?= BASE_URL ?>pages/transactions.php?action=add" class="btn btn-primary">
        + Nouvelle transaction
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon green">💰</div>
        <div>
            <div class="stat-value text-success"><?= money($totalRevenus) ?></div>
            <div class="stat-label">Revenus du mois</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">💸</div>
        <div>
            <div class="stat-value text-danger"><?= money($totalDepenses) ?></div>
            <div class="stat-label">Dépenses du mois</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon <?= $solde >= 0 ? 'blue' : 'red' ?>">⚖️</div>
        <div>
            <div class="stat-value <?= $solde >= 0 ? 'text-success' : 'text-danger' ?>"><?= money($solde) ?></div>
            <div class="stat-label">Solde disponible</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">📋</div>
        <div>
            <div class="stat-value"><?= count($budgets) ?></div>
            <div class="stat-label">Budgets actifs</div>
        </div>
    </div>
</div>

<!-- ── Alertes actives ─────────────────────────────────── -->
<?php if (!empty($alertes)): ?>
<div class="mb-3">
    <?php foreach ($alertes as $a): ?>
    <div class="alert alert-<?= $a['type'] === 'danger' ? 'error' : e($a['type']) ?>" style="margin-bottom:8px;">
        <span class="alert-icon"><?= $a['type'] === 'danger' ? '⚠' : ($a['type'] === 'warning' ? '⚡' : 'ℹ') ?></span>
        <div style="flex:1;">
            <strong><?= e($a['budget_nom']) ?></strong> — <?= e($a['message']) ?>
            <div style="font-size:.75rem;margin-top:2px;"><?= dateFR($a['created_at']) ?></div>
        </div>
        <a href="?mark_read=<?= (int)$a['id'] ?>" class="alert-close" title="Marquer comme lu">×</a>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php
// Marquer alerte comme lue
if (!empty($_GET['mark_read'])) {
    $aObj->markRead((int)$_GET['mark_read'], $uid);
    header('Location: ' . BASE_URL . 'pages/dashboard.php');
    exit;
}
?>

<!-- ── Graphiques ─────────────────────────────────────── -->
<div class="charts-grid mb-3">
    <!-- Camembert -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Dépenses par catégorie</span>
            <span class="text-muted" style="font-size:.8rem;"><?= dateFR($debut) ?> – <?= dateFR($fin) ?></span>
        </div>
        <div class="card-body chart-container">
            <?php if (empty($depCat)): ?>
            <div class="empty-state">
                <span class="empty-state-icon">📊</span>
                <p>Aucune dépense ce mois-ci</p>
            </div>
            <?php else: ?>
            <canvas id="chartPie"></canvas>
            <?php endif; ?>
        </div>
    </div>

    <!-- Courbe évolution -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Évolution sur 12 mois</span>
        </div>
        <div class="card-body chart-container">
            <?php if (empty($evolution)): ?>
            <div class="empty-state">
                <span class="empty-state-icon">📈</span>
                <p>Pas encore de données</p>
            </div>
            <?php else: ?>
            <canvas id="chartLine"></canvas>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ── Histogramme + Budgets ──────────────────────────── -->
<div class="grid-2 mb-3">
    <!-- Histogramme mensuel -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">Histogramme mensuel</span>
        </div>
        <div class="card-body chart-container">
            <canvas id="chartBar"></canvas>
        </div>
    </div>

    <!-- Budgets & consommation -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">État des budgets</span>
            <a href="<?= BASE_URL ?>pages/budgets.php" class="btn btn-ghost btn-sm">Tout voir</a>
        </div>
        <div class="card-body">
            <?php if (empty($budgets)): ?>
            <div class="empty-state">
                <span class="empty-state-icon">🎯</span>
                <p>Aucun budget. <a href="<?= BASE_URL ?>pages/budgets.php?action=add">Créer un budget</a></p>
            </div>
            <?php else: ?>
            <?php foreach (array_slice($budgets, 0, 5) as $b):
                $conso = $txObj->getConsommationBudget((int)$b['id']);
                $p     = pct($conso, (float)$b['plafond_global']);
                $cls   = budgetStatusClass($p);
            ?>
            <div style="margin-bottom:14px;">
                <div class="budget-progress-labels">
                    <span class="fw-bold"><?= e($b['nom']) ?></span>
                    <span class="text-<?= $cls ?>"><?= $p ?>%</span>
                </div>
                <div class="progress">
                    <div class="progress-bar <?= $cls ?>" style="width:<?= min($p,100) ?>%"></div>
                </div>
                <div style="font-size:.75rem;color:var(--text-muted);margin-top:3px;">
                    <?= money($conso) ?> / <?= money((float)$b['plafond_global']) ?>
                    <?php if ($b['is_shared']): ?><span class="badge badge-info" style="margin-left:4px;">Partagé</span><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ── Transactions récentes ──────────────────────────── -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Transactions récentes</span>
        <a href="<?= BASE_URL ?>pages/transactions.php" class="btn btn-ghost btn-sm">Tout voir</a>
    </div>
    <?php if (empty($recentTx)): ?>
    <div class="card-body">
        <div class="empty-state">
            <span class="empty-state-icon">💳</span>
            <h3>Aucune transaction</h3>
            <p><a href="<?= BASE_URL ?>pages/transactions.php?action=add">Ajouter votre première transaction</a></p>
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
                    <th>Type</th>
                    <th class="text-right">Montant</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentTx as $tx): ?>
            <tr>
                <td><?= dateFR($tx['date']) ?></td>
                <td><?= e($tx['description'] ?: '—') ?></td>
                <td>
                    <?php if ($tx['categorie_nom']): ?>
                    <span class="cat-icon" style="background:<?= e($tx['couleur']) ?>22;">
                        <?= e($tx['icone']) ?>
                    </span>
                    <?= e($tx['categorie_nom']) ?>
                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                </td>
                <td><span class="badge badge-<?= $tx['type'] ?>"><?= $tx['type'] === 'revenu' ? 'Revenu' : 'Dépense' ?></span></td>
                <td class="text-right fw-bold <?= $tx['type'] === 'revenu' ? 'text-success' : 'text-danger' ?>">
                    <?= $tx['type'] === 'revenu' ? '+' : '-' ?><?= money((float)$tx['montant']) ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

</main></div>

<!-- Données Chart.js injectées par PHP -->
<script>
window.chartData = {
  pie: {
    labels: <?= json_encode($pieLabels) ?>,
    values: <?= json_encode($pieValues) ?>,
    colors: <?= json_encode(array_map(fn($c) => $c ?: '#2563EB', $pieColors)) ?>,
  },
  line: {
    labels:   <?= json_encode(array_map(fn($m) => date('M Y', strtotime($m . '-01')), $evoLabels)) ?>,
    depenses: <?= json_encode($evoDepenses) ?>,
    revenus:  <?= json_encode($evoRevenus) ?>,
  },
  bar: {
    labels:   <?= json_encode(array_map(fn($m) => date('M Y', strtotime($m . '-01')), $evoLabels)) ?>,
    depenses: <?= json_encode($evoDepenses) ?>,
    revenus:  <?= json_encode($evoRevenus) ?>,
  },
};
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
