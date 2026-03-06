<?php
require_once __DIR__ . '/config.php';
$pdo = getPDO();

// Traitement du formulaire
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $item_id = (int)($_POST['item_id'] ?? 0);
  $date = trim($_POST['date'] ?? '');
  $price = $_POST['price'] !== '' ? (int)$_POST['price'] : null;

  $errors = [];
  if (!$item_id) $errors[] = 'Objet requis.';
  if (!$date) $errors[] = 'Date requise.';
  if ($price === null || $price < 0) $errors[] = 'Prix invalide.';

  if (empty($errors)) {
    // éviter doublon par item/date : si existe -> update, sinon insert
    $exists = $pdo->prepare('SELECT id FROM prices WHERE item_id = ? AND date = ? LIMIT 1');
    $exists->execute([$item_id, $date]);
    $row = $exists->fetch();
    if ($row) {
      $stmt = $pdo->prepare('UPDATE prices SET price = ? WHERE id = ?');
      $stmt->execute([$price, $row['id']]);
      $message = 'Prix mis à jour.';
    } else {
      $stmt = $pdo->prepare('INSERT INTO prices (item_id, date, price) VALUES (?, ?, ?)');
      $stmt->execute([$item_id, $date, $price]);
      $message = 'Prix ajouté.';
    }
  } else {
    $message = implode(' ', $errors);
  }
}

// Récupérer la liste des objets
$items = $pdo->query("SELECT id, label FROM items ORDER BY label ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Ajouter un prix</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <?php require 'navbar.php'; ?>
  <div class="container">
    <div class="card">
      <h1>Ajouter un prix</h1>
      <?php if (!empty(
        $message
      )): ?>
        <p class="muted"><?php echo htmlspecialchars($message); ?></p>
      <?php endif; ?>
      <form method="post">
    <label for="item_id">Objet :</label>
    <select name="item_id" id="item_id" required>
      <option value="">-- Choisir un objet --</option>
      <?php foreach ($items as $item): ?>
        <option value="<?= $item['id'] ?>"><?= htmlspecialchars($item['label']) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="date">Date :</label>
    <input type="date" name="date" id="date" required>

    <label for="price">Prix (en kamas) :</label>
    <input type="number" name="price" id="price" required>

    <button type="submit">Ajouter</button>
  </form>
  <a href="liste.php">&larr; Retour</a>
    </form>
    </div> <!-- /.card -->
  </div> <!-- /.container -->
</body>
</html>
