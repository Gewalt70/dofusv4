<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Liste des prix - Dofus</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <?php require 'navbar.php'; ?>
  <div class="container">
    <div class="card">
      <div class="top-bar">
        <h1>Derniers prix enregistrés</h1>
        <div class="actions">
          <a class="btn" href="add_price.php">Ajouter un prix</a>
          <a class="btn secondary" href="index.php">Tableau</a>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Objet</th>
              <th>Date</th>
              <th>Prix (K)</th>
              <th>Évolution (2 last)</th>
              <th style="text-align:center">Tendance (vs moyenne 3)</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php
            $items = json_decode(file_get_contents(__DIR__ . "/data/items-clean.json"),true);
            $item = $items[391];

            echo $item["name"];

      require_once __DIR__ . '/config.php';
      $pdo = getPDO();

      // Requête pour récupérer les 3 derniers prix par item (MySQL 8+)
      $sql = "
        SELECT i.id as item_id, i.label, p.date, p.price
        FROM items i
        JOIN prices p ON i.id = p.item_id
        WHERE (p.item_id, p.date) IN (
            SELECT item_id, date FROM (
                SELECT item_id, date,
                       ROW_NUMBER() OVER (PARTITION BY item_id ORDER BY date DESC) as rn
                FROM prices
            ) sub
            WHERE rn <= 3
        )
        ORDER BY i.label ASC, p.date DESC
      ";

      $data = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

      // Organiser les prix par item (déjà triés par date DESC)
      $items = [];
      foreach ($data as $row) {
          $items[$row['item_id']]['label'] = $row['label'];
          $items[$row['item_id']]['prices'][] = [
              'date' => $row['date'],
              'price' => $row['price']
          ];
      }

      foreach ($items as $item_id => $item):
          $label = htmlspecialchars($item['label']);
          $prices = $item['prices']; // prix triés desc : 0 = last, 1 = prev, 2 = prev2
          $last_price = isset($prices[0]['price']) ? (float)$prices[0]['price'] : null;
          $prev_price = $prices[1]['price'] ?? null;
          $prev2_price = $prices[2]['price'] ?? null;
          $last_date = $prices[0]['date'] ?? null;

          // Calcul de l'évolution en pourcentage (entre last et prev) — colonne existante
          if ($prev_price !== null && $prev_price != 0) {
              $diff_pct = round((($last_price - $prev_price) / $prev_price) * 100, 2);
              $couleur = $diff_pct >= 0 ? 'green' : 'red';
              $evolution = "<span style='color: $couleur;'>{$diff_pct}%</span>";
          } else {
              $evolution = "<span style='color: gray;'>N/A</span>";
          }

          // Calcul de la moyenne des 3 derniers prix (ou moins si pas assez)
          $sum = 0;
          $count = 0;
          foreach ($prices as $p) {
              if (isset($p['price'])) {
                  $sum += $p['price'];
                  $count++;
              }
          }
          $avg3 = $count > 0 ? round($sum / $count, 2) : null;

          // Calcul du pourcentage entre last_price et avg3 : (last - avg)/avg * 100
          if ($avg3 !== null && $avg3 != 0 && $last_price !== null) {
              $pct_vs_avg = round((($last_price - $avg3) / $avg3) * 100, 2);
              // Choix de la classe en fonction de la magnitude
              if ($pct_vs_avg >= 20) {
                  $trend_class = 'trend-strong-up';
              } elseif ($pct_vs_avg >= 5) {
                  $trend_class = 'trend-mild-up';
              } elseif ($pct_vs_avg > 0) {
                  $trend_class = 'trend-weak-up';
              } elseif ($pct_vs_avg === 0) {
                  $trend_class = 'trend-neutral';
              } elseif ($pct_vs_avg <= -20) {
                  $trend_class = 'trend-strong-down';
              } elseif ($pct_vs_avg <= -5) {
                  $trend_class = 'trend-mild-down';
              } else {
                  $trend_class = 'trend-weak-down';
              }

              // Symbole (▲/▼) selon signe
              if ($pct_vs_avg > 0) {
                  $symbol = '&#9650;'; // ▲
                  $pct_display = '+' . $pct_vs_avg . '%';
              } elseif ($pct_vs_avg < 0) {
                  $symbol = '&#9660;'; // ▼
                  $pct_display = $pct_vs_avg . '%';
              } else {
                  $symbol = '&#8212;'; // —
                  $pct_display = '0%';
              }

              $trend_html = "<span class='trend-badge {$trend_class}' title='Last vs moyenne3: {$pct_display}'>{$symbol} <span>{$pct_display}</span></span>";
          } else {
              // Pas assez de données pour moyenne, afficher neutre (mais si last_price existe on peut afficher 0)
              if ($last_price === null) {
                  $trend_html = "<span class='trend-neutral' title='Pas de données'>&#8212;</span>";
              } else {
                  // Si on a un seul prix, on peut afficher triangle neutre + N/A
                  $trend_html = "<span class='trend-neutral' title='Pas assez de données'>&#8212; <span style='margin-left:.4rem;color:#9ca3af'>N/A</span></span>";
              }
          }
      ?>
        <tr>
          <td><?= $label ?></td>
          <td><?= htmlspecialchars($last_date) ?></td>
          <td><?= $last_price !== null ? number_format($last_price, 0, ',', ' ') . ' Kamas' : 'N/A' ?></td>
          <td><?= $evolution ?></td>
          <td style="text-align:center;"><?= $trend_html ?></td>
          <td>
            <a href="edit_price.php?id=<?= $item_id ?>">Modifier</a>
            <a href="delete_price.php?id=<?= $item_id ?>" onclick="return confirm('Supprimer cette entrée ?');">Supprimer</a>
          </td>
        </tr>
      <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>