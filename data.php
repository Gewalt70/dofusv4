<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

try {
    $pdo = getPDO();

    // Récupérer toutes les dates (distinctes et triées)
    $stmt = $pdo->query("SELECT DISTINCT date FROM prices ORDER BY date ASC");
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Récupérer tous les objets
    $stmt = $pdo->query("SELECT id, key_name, label FROM items");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = ['dates' => $dates];
    $labels = [];

    foreach ($items as $item) {
        $labels[$item['key_name']] = $item['label'];

        // Préparer les prix (null si absent à une date donnée)
        $query = $pdo->prepare("
            SELECT p.date, p.price
            FROM prices p
            WHERE p.item_id = ?
            ORDER BY p.date ASC
        ");
        $query->execute([$item['id']]);
        $priceRows = $query->fetchAll(PDO::FETCH_KEY_PAIR); // [date => price]

        $prices = [];
        foreach ($dates as $date) {
            $prices[] = isset($priceRows[$date]) ? (int)$priceRows[$date] : null;
        }

        $data[$item['key_name']] = $prices;
    }

    echo json_encode(['rawData' => $data, 'itemLabels' => $labels]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}