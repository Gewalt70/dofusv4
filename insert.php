<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Insertion des prix - Dofus</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="container">
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_once __DIR__ . '/config.php';
  try {
    $pdo = getPDO();
  } catch (PDOException $e) {
    die("<p style='color:red;'>Erreur de connexion : " . $e->getMessage() . "</p>");
  }

  $itemLabel = trim($_POST['item_name'] ?? '');
  $prices = $_POST['prices'] ?? [];

  if ($itemLabel === '') {
    echo "<p style='color:red;'>Nom d'objet requis.</p>";
  } else {
    $keyName = strtolower(preg_replace('/[^a-z0-9]+/', '_', $itemLabel));

    $stmt = $pdo->prepare("SELECT id FROM items WHERE key_name = ?");
    $stmt->execute([$keyName]);
    $item = $stmt->fetch();

    if ($item) {
      $itemId = $item['id'];
    } else {
      $stmt = $pdo->prepare("INSERT INTO items (key_name, label) VALUES (?, ?)");
      $stmt->execute([$keyName, $itemLabel]);
      $itemId = $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare("INSERT INTO prices (item_id, date, price) VALUES (?, ?, ?)");
    $count = 0;
    foreach ($prices as $date => $price) {
      if ($price === '' || !is_numeric($price)) continue;
      $stmt->execute([$itemId, $date, (int)$price]);
      $count++;
    }

    $message = "<span style='color:lightgreen;'>$count données insérées pour : " . htmlspecialchars($itemLabel) . "</span>";
  }
}
?>
<?php
try {
  require_once __DIR__ . '/config.php';
  $pdo = getPDO();

  $today = date('Y-m-d');

  // Requête pour récupérer tous les items avec indication de présence de prix pour aujourd'hui
  $stmt = $pdo->query("
    SELECT i.label, 
           EXISTS (
             SELECT 1 FROM prices p 
             WHERE p.item_id = i.id AND p.date = '$today'
           ) AS has_today_price
    FROM items i
    ORDER BY i.label ASC
  ");

  $items = $stmt->fetchAll();

  if (!empty($message)) echo '<p class="muted">' . $message . '</p>';
  if ($items) {
    echo "<div class='card'>";
    echo "<h3>Liste des objets enregistrés :</h3>";
    echo "<ul>";
    foreach ($items as $item) {
      $class = $item['has_today_price'] ? "highlight" : "";
      echo "<li class='$class'>" . htmlspecialchars($item['label']) . "</li>";
    }
    echo "</ul>";
    echo "</div>";
  } else {
    echo "<p>Aucun objet enregistré pour le moment.</p>";
  }
} catch (PDOException $e) {
  echo "<p style='color:red;'>Erreur lors de la récupération des items : " . $e->getMessage() . "</p>";
}
?>

<div class="card">
  <h2>Insertion des prix d'objet</h2>
  <form method="POST">
    <label for="item-name">Nom de l'objet :</label>
    <input type="text" id="item-name" name="item_name" required>

    <h3>Prix par date :</h3>

    <?php
    $dates = [
      '2023-06-03', '2024-04-15', '2024-09-15', '2024-10-29', '2024-11-15',
      '2024-11-30', '2025-01-16', '2025-02-15', '2025-03-07', '2025-04-20', '2025-06-08'
    ];

    // Ajout de la date d'aujourd'hui si elle n'est pas déjà dans la liste
    $today = date('Y-m-d');
    if (!in_array($today, $dates)) {
      array_unshift($dates, $today); // l'ajouter au début
    }

    // Affichage des champs
    foreach ($dates as $date) {
      echo "<label>$date</label>\n";
      echo "<input type='number' name='prices[$date]' step='0.01'>\n";
    }
    ?>

    <input type="submit" value="Insérer les données">
  </form>
</div> <!-- /.container -->

</body>
</html>
