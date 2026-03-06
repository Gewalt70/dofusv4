<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/inc/investments_helpers.php';
require_once __DIR__ . '/inc/investments_crud.php';

try {
    $pdo = getPDO();
    $invTable = detectInvestmentTable($pdo);
    if (!$invTable) throw new Exception('Table d\'investissements introuvable.');

    // determine requested id or all
    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $investments = $id ? fetchInvestments($pdo, $invTable, detectInvestmentColumns($pdo, $invTable), null) : fetchInvestments($pdo, $invTable, detectInvestmentColumns($pdo, $invTable), null);

    // If specific id requested, filter
    if ($id) {
        $investments = array_values(array_filter($investments, fn($i) => (int)$i['id'] === $id));
    }

    $itemLabels = [];
    $series = [];
    $allDates = [];

    foreach ($investments as $inv) {
        $inv_id = (int)$inv['id'];
        $title = $inv['titre'] ?? ('#' . $inv_id);
        $itemLabels[$inv_id] = $title;

        $purchase_price = isset($inv['prix']) ? (int)$inv['prix'] : 0;
        $purchase_date = $inv['date_ajout'] ?? date('Y-m-d');

        // collect updates
        $updates = fetch_investment_updates($pdo, $inv_id);
        $datesSet = [$purchase_date];
        foreach ($updates as $u) {
            if (!empty($u['update_date'])) $datesSet[] = $u['update_date'];
        }
        foreach ($datesSet as $d) if (!empty($d)) $allDates[$d] = true;

        // determine investment quantity if possible
        $inv_qty = null;
        // check possible qty-like fields on investment row
        foreach (['qty','qte','quantity','quantite','amount','montant'] as $k) {
            if (array_key_exists($k, $inv) && $inv[$k] !== null) { $inv_qty = (int)$inv[$k]; break; }
        }
        // try parsing title like "x300" or " x 300" or "×300"
        if ($inv_qty === null) {
            if (preg_match('/(?:\bx|×)\s*(\d+)\b/i', $title, $m)) {
                $inv_qty = (int)$m[1];
            } elseif (preg_match('/\b(\d+)\s*(?:x|×)\b/i', $title, $m2)) {
                $inv_qty = (int)$m2[1];
            }
        }
        if ($inv_qty === null) $inv_qty = 1; // fallback to 1

        // Build revenueByDate as (realized_sales + inventory_value_at_date)
        $updatesByDate = [];
        foreach ($updates as $u) {
            if (empty($u['update_date'])) continue;
            $updatesByDate[$u['update_date']][] = $u;
        }

        $revenueByDate = [];
        $cumulativeSold = 0;
        $cumulativeSalesAmount = 0;
        $lastExpectedPrice = null;

        // we will fill per date when building final arrays (after global dates are known)
        $series[$inv_id] = [
            'title' => $title,
            'purchase_date' => $purchase_date,
            'purchase_price' => $purchase_price,
            'revenueByDate' => $revenueByDate,
            'raw_updates' => $updates,
            'inv_qty' => $inv_qty,
            'updatesByDate' => $updatesByDate,
            'internal_state' => [
                'initial_qty' => $inv_qty
            ]
        ];
    }

    // build global sorted dates
    $dates = array_keys($allDates);
    sort($dates);

    // For each investment build data points: net = -purchase_price + (realized_sales + inventory_value_at_date)
    $datasets = [];
    foreach ($series as $inv_id => $info) {
        $data = [];
        $cumulativeSold = 0;
        $cumulativeSalesAmount = 0;
        $lastExpectedPrice = null;
        $inv_qty = $info['inv_qty'] ?? 1;

        foreach ($dates as $d) {
            // process updates on this date if any
            if (!empty($info['updatesByDate'][$d])) {
                foreach ($info['updatesByDate'][$d] as $u) {
                    $qty = isset($u['qty']) && $u['qty'] !== null ? (int)$u['qty'] : 0;
                    $price = isset($u['price']) && $u['price'] !== null ? (int)$u['price'] : null;
                    $expected = isset($u['expected_price']) && $u['expected_price'] !== null ? (int)$u['expected_price'] : null;

                    if ($qty > 0 && $price !== null) {
                        // sale
                        $cumulativeSold += $qty;
                        $cumulativeSalesAmount += $qty * $price;
                    }
                    // update expected price (used to value remaining inventory)
                    if ($expected !== null) {
                        $lastExpectedPrice = $expected;
                    }
                }
            }

            $remainingQty = max(0, $inv_qty - $cumulativeSold);
            $inventoryValue = ($lastExpectedPrice !== null) ? ($remainingQty * $lastExpectedPrice) : 0;
            $revenueOnDate = $cumulativeSalesAmount + $inventoryValue;

            $net = -((int)$info['purchase_price']) + $revenueOnDate;
            $data[] = $net;
        }

        $datasets[] = [
            'label' => $info['title'],
            'data' => $data,
            'id' => $inv_id,
            'raw_updates' => count($info['raw_updates'] ?? []),
            'updates' => array_values($info['raw_updates'] ?? []),
            'revenueByDate' => $info['revenueByDate']
        ];
    }

    echo json_encode(['dates' => $dates, 'datasets' => $datasets, 'itemLabels' => $itemLabels]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
