<?php
// inc/investments_helpers.php
// Helpers to detect investments table/columns and fetch investments compactly

function detectInvestmentTable(PDO $pdo): ?string
{
    $candidates = ['investissements', 'investments', 'investment'];
    foreach ($candidates as $t) {
        $q = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
        $q->execute([DB_NAME, $t]);
        if ($q->fetchColumn()) return $t;
    }
    return null;
}

function detectInvestmentColumns(PDO $pdo, string $invTable): array
{
    $res = [
        'idCol' => 'id',
        'titleCol' => null,
        'priceCol' => null,
        'itemIdCol' => null,
        'categoriesIdCol' => null,
        'dateCol' => null,
        'notesCol' => null,
        'colsInfo' => [],
        'hasNotes' => false,
    ];

    try {
        $colStmt = $pdo->prepare("SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
        $colStmt->execute([DB_NAME, $invTable]);
        $rows = $colStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $n = $r['COLUMN_NAME']; $t = strtolower($r['DATA_TYPE']);
            $res['colsInfo'][$n] = $t;
        }

        // FKs
        $fkStmt = $pdo->prepare("SELECT COLUMN_NAME, REFERENCED_TABLE_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL");
        $fkStmt->execute([DB_NAME, $invTable]);
        while ($fk = $fkStmt->fetch(PDO::FETCH_ASSOC)) {
            $col = $fk['COLUMN_NAME']; $ref = strtolower($fk['REFERENCED_TABLE_NAME']);
            if ($ref === 'items') $res['itemIdCol'] = $col;
            if ($ref === 'categories') $res['categoriesIdCol'] = $col;
        }

        $names = array_map('strtolower', array_keys($res['colsInfo']));
        $pickBy = function($cands) use ($names) {
            foreach ($cands as $c) {
                $i = array_search(strtolower($c), $names);
                if ($i !== false) return $names[$i];
            }
            return null;
        };

        $res['titleCol'] = $pickBy(['titre','title','name','label']) ?: $res['titleCol'];
        if (!$res['titleCol']) {
            foreach ($res['colsInfo'] as $cn => $dt) {
                if (in_array($dt, ['varchar','char','text']) && strtolower($cn) !== 'id') { $res['titleCol'] = $cn; break; }
            }
        }

        $res['priceCol'] = $pickBy(['prix','price','cost','amount','montant','prix_k']) ?: $res['priceCol'];
        if (!$res['priceCol']) {
            foreach ($res['colsInfo'] as $cn => $dt) {
                if (in_array($dt, ['int','bigint','smallint','mediumint','decimal','float','double'])) { $res['priceCol'] = $cn; break; }
            }
        }

        if (!$res['itemIdCol']) $res['itemIdCol'] = $pickBy(['item_id','itemid','item']);
        if (!$res['categoriesIdCol']) $res['categoriesIdCol'] = $pickBy(['categories_id','category_id','categorie_id','categorieid']);
        $res['dateCol'] = $pickBy(['date_ajout','created_at','date','date_added','added_at']) ?: $res['dateCol'];
        if (!$res['dateCol']) {
            foreach ($res['colsInfo'] as $cn => $dt) {
                if (in_array($dt, ['date','datetime','timestamp'])) { $res['dateCol'] = $cn; break; }
            }
        }
        $res['notesCol'] = $pickBy(['notes','note','description','comment','remarks','memo','infos']);
        $res['hasNotes'] = (bool)$res['notesCol'];

    } catch (Exception $e) {
        // ignore
    }

    return $res;
}

function fetchInvestments(PDO $pdo, string $invTable, array $columns, ?string $catField = null): array
{
    $idCol = $columns['idCol'] ?? 'id';
    $titleCol = $columns['titleCol'] ?? null;
    $priceCol = $columns['priceCol'] ?? null;
    $categoriesIdCol = $columns['categoriesIdCol'] ?? null;
    $dateCol = $columns['dateCol'] ?? null;
    $notesCol = $columns['notesCol'] ?? null;

    $categoryCol = $catField ? "c.{$catField} AS category_nom" : "NULL AS category_nom";
    $colsParts = [];
    $colsParts[] = "i.{$idCol} AS id";
    $colsParts[] = $titleCol ? "i.{$titleCol} AS titre" : "NULL AS titre";
    $colsParts[] = $priceCol ? "i.{$priceCol} AS prix" : "NULL AS prix";
    $colsParts[] = $categoriesIdCol ? "i.{$categoriesIdCol} AS categories_id" : "NULL AS categories_id";
    $colsParts[] = $categoryCol;
    $colsParts[] = $dateCol ? "i.{$dateCol} AS date_ajout" : "NULL AS date_ajout";
    if (!empty($notesCol)) $colsParts[] = "i.{$notesCol} AS notes";
    $cols = implode(', ', $colsParts);

    $joinCategory = $categoriesIdCol ? "LEFT JOIN categories c ON c.id = i.{$categoriesIdCol}" : "LEFT JOIN categories c ON 1=0";
    $orderBy = $dateCol ? "i.{$dateCol} DESC" : "i.{$idCol} DESC";
    $sql = "SELECT $cols FROM {$invTable} i {$joinCategory} ORDER BY {$orderBy}";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Detect columns for investment_updates table and return mapping to canonical names
function detectUpdateColumns(PDO $pdo): array
{
    $table = 'investment_updates';
    $candidates = [
        'investment_id' => ['investment_id','investmentid','invest_id','investissement_id','investmentid'],
        'qty' => ['qty','qte','quantity','quantite'],
        'price' => ['price','prix','unit_price','unitprice','price_unit'],
        'expected_price' => ['expected_price','expected','expected_price_k','prix_attendu','prix_expect','expectedprice'],
        'type' => ['type'],
        'update_date' => ['update_date','date','date_update','created_at','date_added']
    ];

    $mapping = [];
    try {
        $colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
        $colStmt->execute([DB_NAME, $table]);
        $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
        $lowerCols = array_map('strtolower', $cols);
        foreach ($candidates as $canon => $cands) {
            foreach ($cands as $cand) {
                $i = array_search(strtolower($cand), $lowerCols);
                if ($i !== false) { $mapping[$canon] = $cols[$i]; break; }
            }
        }
    } catch (Exception $e) {
        // ignore
    }

    return $mapping;
}

function mappingSummary(array $columns): string
{
    $mapping = [];
    $mapping[] = 'title=' . ($columns['titleCol'] ?? 'N/A');
    $mapping[] = 'price=' . ($columns['priceCol'] ?? 'N/A');
    $mapping[] = 'categories=' . ($columns['categoriesIdCol'] ?? 'N/A');
    $mapping[] = 'date=' . ($columns['dateCol'] ?? 'N/A');
    $mapping[] = 'notes=' . ($columns['notesCol'] ?? 'N/A');
    return implode(', ', $mapping);
}

?>