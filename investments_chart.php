<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Graphique Investissements — Dofus</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/investments_helpers.php';
require_once __DIR__ . '/inc/investments_crud.php';

$pdo = getPDO();
$invTable = detectInvestmentTable($pdo);
$columns = $invTable ? detectInvestmentColumns($pdo, $invTable) : [];
$investments = $invTable ? fetchInvestments($pdo, $invTable, $columns) : [];

// Flash message (from actions)
$flashMessage = popMessage();

$currentId = isset($_GET['id']) ? (int)$_GET['id'] : 'all';
?>

<?php require 'navbar.php'; ?>

<div class="container">
  <div class="card">
    <h2>Graphique des investissements</h2>
    <div id="filters" class="filters">
      <button data-id="all" class="<?= $currentId === 'all' ? 'active' : '' ?>">Tous</button>
      <?php foreach ($investments as $inv): ?>
        <button data-id="<?= htmlspecialchars($inv['id']) ?>" class="<?= $currentId !== 'all' && (int)$currentId === (int)$inv['id'] ? 'active' : '' ?>"><?= htmlspecialchars($inv['titre'] ?? ('#' . $inv['id'])) ?></button>
      <?php endforeach; ?>
    </div>

    <canvas id="chart" width="800" height="400"></canvas>
    <div id="chart-message" class="notice" style="display:<?= $flashMessage ? 'block' : 'none' ?>; margin-top:8px"><?= $flashMessage ? htmlspecialchars($flashMessage) : '' ?></div>
    <div id="chart-error" class="notice" style="display:none; margin-top:8px"></div>

    <h3>Ajouter une mise à jour (vente / prix attendu)</h3>
    <form method="post" action="investments.php">
      <input type="hidden" name="action" value="create_update">
      <label>Investissement:
        <select name="investment_id">
          <?php foreach ($investments as $inv): ?>
            <option value="<?= htmlspecialchars($inv['id']) ?>" <?= $currentId !== 'all' && (int)$currentId === (int)$inv['id'] ? 'selected' : '' ?>><?= htmlspecialchars($inv['titre'] ?? ('#' . $inv['id'])) ?></option>
          <?php endforeach; ?>
        </select>
      </label><br>
      <label>Quantité (vente):<br><input type="number" name="qty" value="0"></label><br>
      <label>Prix unitaire (vente):<br><input type="number" name="price"></label><br>
      <label>Prix attendu (optionnel):<br><input type="number" name="expected_price"></label><br>
      <label>Type:<br>
        <select name="type">
          <option value="sale">Vente</option>
          <option value="expected">Prix attendu</option>
          <option value="adjustment">Ajustement</option>
        </select>
      </label><br>
      <label>Date:<br><input type="date" name="update_date" value="<?= date('Y-m-d') ?>"></label><br>
      <input type="hidden" name="return_to" value="<?= 'investments_chart.php' . ($currentId !== 'all' ? '?id=' . urlencode($currentId) : '') ?>">
      <button type="submit">Enregistrer</button>
    </form>

  </div>
</div>

<script>
  const ctx = document.getElementById('chart').getContext('2d');
  let chart;
  const errorDiv = document.getElementById('chart-error');
  const messageDiv = document.getElementById('chart-message');
  const colors = ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#6366f1', '#22c55e', '#eab308', '#f87171', '#3b82f6'];

  function showError(msg) {
    errorDiv.style.display = 'block';
    errorDiv.textContent = msg;
    console.error(msg);
  }
  function clearError(){ errorDiv.style.display = 'none'; errorDiv.textContent = ''; }

  function fetchData(id='all'){
    const url = 'investments_chart_data.php' + (id === 'all' ? '' : '?id=' + encodeURIComponent(id));
    return fetch(url).then(r => {
      if (!r.ok) return r.text().then(t => { throw new Error(t || ('HTTP ' + r.status)); });
      return r.json();
    });
  }

  function render(data){
    clearError();
    if (!data || !data.dates || !data.datasets) {
      showError('Données de graphique invalides.');
      return;
    }

    // debug: check raw updates counts
    const totalRawUpdates = data.datasets.reduce((s, ds) => s + (ds.raw_updates || 0), 0);
    console.info('datasets', data.datasets.map(d => ({ label: d.label, raw_updates: d.raw_updates })));
    if (totalRawUpdates === 0) {
      showError('Aucune mise à jour détectée pour les investissements sélectionnés.');
    }

    const datasets = data.datasets.map((d,i) => ({
      label: d.label,
      data: d.data,
      borderColor: colors[i % colors.length],
      backgroundColor: (colors[i % colors.length] + '33'),
      fill: true,
      tension: 0.3
    }));

    if (!chart) {
      chart = new Chart(ctx, {
        type: 'line',
        data: { labels: data.dates, datasets },
        options: { responsive: true }
      });
    } else {
      chart.data.labels = data.dates;
      chart.data.datasets = datasets;
      chart.update();
    }
  }

  // init with selected
  const current = '<?= $currentId ?>';
  fetchData(current).then(render).catch(err => showError(err.message || String(err)));

  document.querySelectorAll('#filters button').forEach(btn => {
    btn.onclick = () => {
      document.querySelectorAll('#filters button').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const id = btn.dataset.id;
      fetchData(id).then(render).catch(err => showError(err.message || String(err)));
    };
  });
</script>

</body>
</html>