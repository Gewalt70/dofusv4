<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/investments_helpers.php';
require_once __DIR__ . '/inc/investments_crud.php';

$pdo = getPDO();

// Detect investments table and columns
$invTable = detectInvestmentTable($pdo);
$columns = $invTable ? detectInvestmentColumns($pdo, $invTable) : [];

// Detect categories table and the best text field for the category name
$catTable = null;
$catField = null;
$categories = [];
try {
    $tstmt = $pdo->prepare("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'categories'");
    $tstmt->execute([DB_NAME]);
    if ($tstmt->fetchColumn()) {
        $catTable = 'categories';
        $colStmt = $pdo->prepare("SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
        $colStmt->execute([DB_NAME, $catTable]);
        $cols = $colStmt->fetchAll(PDO::FETCH_ASSOC);
        $names = array_map(function($r){ return $r['COLUMN_NAME']; }, $cols);
        $candidates = ['nom','name','label','titre','title'];
        foreach ($candidates as $c) { if (in_array($c, $names)) { $catField = $c; break; } }
        if (!$catField) {
            foreach ($cols as $r) {
                if (in_array(strtolower($r['DATA_TYPE']), ['varchar','char','text'])) { $catField = $r['COLUMN_NAME']; break; }
            }
        }
        if ($catField) {
            $q = $pdo->prepare("SELECT id, {$catField} AS nom FROM {$catTable} ORDER BY {$catField} ASC");
            $q->execute();
            $categories = $q->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} catch (Exception $e) {
    // ignore detection errors
}

// Handle POST actions via the centralized handler (it will redirect)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handleInvestmentsPost($pdo, $invTable, $columns, $catField);
    // handleInvestmentsPost will redirect
}

$investments = $invTable ? fetchInvestments($pdo, $invTable, $columns) : [];
$message = popMessage();

?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Investissements — Dofus</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container">
  <div class="card">
    <h2>Investissements</h2>
    <?php if ($message): ?>
      <div class="notice"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (!$invTable): ?>
      <p>Aucune table d'investissements détectée. Vérifiez votre base de données ou exécutez la migration correspondante.</p>
    <?php else: ?>
      <p><strong>Table détectée :</strong> <?= htmlspecialchars($invTable) ?></p>
      <p><strong>Mapping :</strong> <?= htmlspecialchars(mappingSummary($columns)) ?></p>

      <h3>Ajouter un investissement</h3>
      <form method="post">
        <input type="hidden" name="action" value="create_investment">
        <label>Titre:<br><input type="text" name="titre" required></label><br>
        <label>Prix (kamas):<br><input type="number" name="prix" required></label><br>
        <?php if ($columns['categoriesIdCol']): ?>
          <?php if ($catTable && !empty($categories)): ?>
            <label>Catégorie:<br>
              <select name="categorie_id">
                <option value="">— Sans catégorie —</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </label><br>
          <?php else: ?>
            <label>Catégorie (id):<br><input type="number" name="categorie_id"></label><br>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($columns['dateCol']): ?>
          <label>Date d'ajout:<br><input type="date" name="date_ajout" value="<?= date('Y-m-d') ?>"></label><br>
        <?php endif; ?>
        <?php if ($columns['notesCol']): ?>
          <label>Notes:<br><textarea name="notes"></textarea></label><br>
        <?php endif; ?>
        <button type="submit">Ajouter</button>
      </form>

      <h3>Catégories</h3>
      <?php if (!$catTable): ?>
        <p>Aucune table <code>categories</code> trouvée.</p>
      <?php else: ?>
        <form method="post" style="margin-bottom:12px">
          <input type="hidden" name="action" value="create_category">
          <label>Nom catégorie:<br><input type="text" name="nom" required></label>
          <button type="submit">Ajouter</button>
        </form>

        <table>
          <thead><tr><th>ID</th><th>Nom</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td><?= htmlspecialchars($c['id']) ?></td>
                <td>
                  <form method="post" style="display:inline">
                    <input type="hidden" name="action" value="edit_category">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <input type="text" name="nom" value="<?= htmlspecialchars($c['nom']) ?>">
                    <button type="submit">Enregistrer</button>
                  </form>
                </td>
                <td>
                  <form method="post" style="display:inline">
                    <input type="hidden" name="action" value="delete_category">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>">
                    <button type="submit" onclick="return confirm('Supprimer la catégorie et détacher les investissements ?')">Supprimer</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>

      <h3>Liste</h3>
      <table>
        <thead><tr><th>ID</th><th>Titre</th><th>Prix</th><th>Catégorie</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($investments as $inv): ?>
            <tr>
              <td><?= htmlspecialchars($inv['id']) ?></td>
              <td><?= htmlspecialchars($inv['titre'] ?? '') ?></td>
              <td><?= htmlspecialchars($inv['prix'] ?? '') ?></td>
              <td><?= htmlspecialchars($inv['category_nom'] ?? '') ?></td>
              <td><?= htmlspecialchars($inv['date_ajout'] ?? '') ?></td>
              <td>
                <a href="investments_chart.php?id=<?= urlencode($inv['id']) ?>">Graphique</a>
                <form method="post" style="display:inline">
                  <input type="hidden" name="action" value="delete_investment">
                  <input type="hidden" name="id" value="<?= htmlspecialchars($inv['id']) ?>">
                  <button type="submit" onclick="return confirm('Supprimer?')">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

</body>
</html>