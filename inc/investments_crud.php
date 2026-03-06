<?php
// inc/investments_crud.php
// Centralise CRUD operations for investments.php

function create_category(PDO $pdo, string $nom, $unused = null): string
{
    $nom = trim($nom);
    $key_name = $nom;
    if ($nom === '') return 'Nom requis.';
    // Vérifier si la clé existe déjà
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE key_name = ? LIMIT 1");
    $stmt->execute([$key_name]);
    if ($stmt->fetch()) {
        return 'Erreur : Cette clé existe déjà.';
    }
    try {
        $ins = $pdo->prepare("INSERT INTO categories (key_name, name) VALUES (?, ?)");
        $ins->execute([$key_name, $nom]);
    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            return "Erreur : clé déjà utilisée ou vide.";
        }
        return "Erreur SQL : " . $e->getMessage();
    }
    return 'Catégorie créée.';
}

function edit_category(PDO $pdo, int $id, string $nom, string $catField): string
{
    $nom = trim($nom);
    if ($nom === '') return 'Nom de catégorie requis.';
    $upd = $pdo->prepare("UPDATE categories SET {$catField} = ? WHERE id = ?");
    $upd->execute([$nom, $id]);
    return 'Catégorie mise à jour.';
}

function delete_category(PDO $pdo, int $id, ?string $invTable, ?string $categoriesIdCol): string
{
    if ($invTable && $categoriesIdCol) {
        $pdo->prepare("UPDATE {$invTable} SET {$categoriesIdCol} = NULL WHERE {$categoriesIdCol} = ?")->execute([$id]);
    }
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    return 'Catégorie supprimée.';
}

function create_investment(PDO $pdo, string $invTable, array $columns, array $data): string
{
    $titleCol = $columns['titleCol'] ?? null;
    $priceCol = $columns['priceCol'] ?? null;
    $categoriesIdCol = $columns['categoriesIdCol'] ?? null;
    $dateCol = $columns['dateCol'] ?? null;
    $notesCol = $columns['notesCol'] ?? null;

    $titre = trim($data['titre'] ?? '');
    $prix = isset($data['prix']) && is_numeric($data['prix']) ? (int)$data['prix'] : null;
    $categorie_id = $data['categorie_id'] ? (int)$data['categorie_id'] : null;
    $date_ajout = $data['date_ajout'] ?? date('Y-m-d');
    $notes = $notesCol ? trim($data['notes'] ?? '') : null;

    if ($titre === '') return 'Titre requis.';
    if ($prix === null) return 'Prix valide requis.';

    $fields = [];
    $placeholders = [];
    $params = [];
    // only add fields that exist
    if ($titleCol) { $fields[] = $titleCol; $placeholders[] = '?'; $params[] = $titre; }
    if ($priceCol) { $fields[] = $priceCol; $placeholders[] = '?'; $params[] = $prix; }
    if ($categoriesIdCol) { $fields[] = $categoriesIdCol; $placeholders[] = '?'; $params[] = $categorie_id; }
    if ($dateCol) { $fields[] = $dateCol; $placeholders[] = '?'; $params[] = $date_ajout; }
    if ($notesCol) { $fields[] = $notesCol; $placeholders[] = '?'; $params[] = $notes; }

    if (empty($fields)) return 'Aucune colonne valide pour insérer.';
    $sql = "INSERT INTO {$invTable} (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return 'Investissement ajouté.';
}

function edit_investment(PDO $pdo, string $invTable, array $columns, int $inv_id, array $data): string
{
    $titleCol = $columns['titleCol'] ?? null;
    $priceCol = $columns['priceCol'] ?? null;
    $categoriesIdCol = $columns['categoriesIdCol'] ?? null;
    $dateCol = $columns['dateCol'] ?? null;
    $notesCol = $columns['notesCol'] ?? null;

    $titre = trim($data['titre'] ?? '');
    $prix = isset($data['prix']) && is_numeric($data['prix']) ? (int)$data['prix'] : null;
    $categorie_id = $data['categorie_id'] ? (int)$data['categorie_id'] : null;
    $date_ajout = $data['date_ajout'] ?? date('Y-m-d');
    $notes = $notesCol ? trim($data['notes'] ?? '') : null;

    if ($titre === '') return 'Titre requis.';
    if ($prix === null) return 'Prix valide requis.';

    $updateParts = [];
    $params = [];
    if ($titleCol) { $updateParts[] = "{$titleCol} = ?"; $params[] = $titre; }
    if ($priceCol) { $updateParts[] = "{$priceCol} = ?"; $params[] = $prix; }
    if ($categoriesIdCol) { $updateParts[] = "{$categoriesIdCol} = ?"; $params[] = $categorie_id; }
    if ($dateCol) { $updateParts[] = "{$dateCol} = ?"; $params[] = $date_ajout; }
    if ($notesCol) { $updateParts[] = "{$notesCol} = ?"; $params[] = $notes; }

    if (empty($updateParts)) return 'Aucune colonne valide pour mettre à jour.';
    $params[] = $inv_id;
    $sql = "UPDATE {$invTable} SET " . implode(', ', $updateParts) . " WHERE {$columns['idCol']} = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return 'Investissement mis à jour.';
}

function delete_investment(PDO $pdo, string $invTable, int $inv_id, string $idCol = 'id'): string
{
    $stmt = $pdo->prepare("DELETE FROM {$invTable} WHERE {$idCol} = ?");
    $stmt->execute([$inv_id]);
    return 'Investissement supprimé.';
}

// --- Investment updates (sales/expected/adjustments) ---
function create_investment_update(PDO $pdo, array $data): string
{
    $mapping = detectUpdateColumns($pdo);
    $investmentField = $mapping['investment_id'] ?? 'investment_id';
    $qtyField = $mapping['qty'] ?? null;
    $priceField = $mapping['price'] ?? null;
    $expectedField = $mapping['expected_price'] ?? null;
    $typeField = $mapping['type'] ?? null;
    $dateField = $mapping['update_date'] ?? null;

    $investment_id = isset($data['investment_id']) ? (int)$data['investment_id'] : 0;
    $qty = isset($data['qty']) ? (int)$data['qty'] : 0;
    $price = isset($data['price']) && is_numeric($data['price']) ? (int)$data['price'] : null;
    $expected_price = isset($data['expected_price']) && is_numeric($data['expected_price']) ? (int)$data['expected_price'] : null;
    $type = trim($data['type'] ?? 'update');
    $update_date = $data['update_date'] ?? date('Y-m-d');

    if ($investment_id <= 0) return 'Investment ID invalide.';
    if ($qty === 0 && $expected_price === null && $price === null) return 'Quantité ou prix attendu/reel requis.';

    // Build insert using only available columns
    $cols = [];
    $placeholders = [];
    $params = [];

    $cols[] = $investmentField; $placeholders[] = '?'; $params[] = $investment_id;
    if ($qtyField !== null) { $cols[] = $qtyField; $placeholders[] = '?'; $params[] = $qty; }
    if ($priceField !== null) { $cols[] = $priceField; $placeholders[] = '?'; $params[] = $price; }
    if ($expectedField !== null) { $cols[] = $expectedField; $placeholders[] = '?'; $params[] = $expected_price; }
    if ($typeField !== null) { $cols[] = $typeField; $placeholders[] = '?'; $params[] = $type; }
    if ($dateField !== null) { $cols[] = $dateField; $placeholders[] = '?'; $params[] = $update_date; }

    if (empty($cols)) return 'Aucune colonne valide trouvée pour enregistrer la mise à jour.';

    $sql = 'INSERT INTO investment_updates (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);
    try {
        $stmt->execute($params);
        return 'Mise à jour enregistrée.';
    } catch (PDOException $e) {
        return 'Erreur SQL: ' . $e->getMessage();
    }
}

function delete_investment_update(PDO $pdo, int $id): string
{
    $stmt = $pdo->prepare("DELETE FROM investment_updates WHERE id = ?");
    $stmt->execute([$id]);
    return 'Mise à jour supprimée.';
}

function fetch_investment_updates(PDO $pdo, ?int $investment_id = null): array
{
    // Normalize column names to canonical keys
    $mapping = detectUpdateColumns($pdo);
    $canonKeys = ['investment_id','qty','price','expected_price','type','update_date'];
    $actualSelect = [];
    // build select: if mapping exists, select actual column AS canon, otherwise select NULL AS canon
    foreach ($canonKeys as $k) {
        if (isset($mapping[$k]) && $mapping[$k]) {
            $actualSelect[] = "{$mapping[$k]} AS {$k}";
        } else {
            $actualSelect[] = "NULL AS {$k}";
        }
    }
    // always include id
    $actualSelect[] = 'id';
    $select = implode(', ', $actualSelect);

    $orderBy = ($mapping['update_date'] ?? 'id');

    if ($investment_id === null) {
        $stmt = $pdo->query("SELECT {$select} FROM investment_updates ORDER BY {$orderBy} ASC, id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    // use the actual investment id column in WHERE if known
    $invCol = $mapping['investment_id'] ?? 'investment_id';
    $stmt = $pdo->prepare("SELECT {$select} FROM investment_updates WHERE {$invCol} = ? ORDER BY {$orderBy} ASC, id ASC");
    $stmt->execute([$investment_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Entrypoint to handle POST operations (keeps same redirect behavior)
function handleInvestmentsPost(PDO $pdo, ?string $invTable, array $columns, ?string $catField): void
{
    $action = $_POST['action'] ?? '';
    $message = '';

    try {
        if ($action === 'create_category') {
            $message = create_category($pdo, $_POST['nom'] ?? '', $_POST['key_name'] ?? '');
        }
        if ($action === 'edit_category') {
            $message = edit_category($pdo, (int)($_POST['id'] ?? 0), $_POST['nom'] ?? '', $catField);
        }
        if ($action === 'delete_category') {
            $message = delete_category($pdo, (int)($_POST['id'] ?? 0), $invTable, $columns['categoriesIdCol'] ?? null);
        }

        if ($action === 'create_investment') {
            if (!$invTable) { $message = "Table d'investissements introuvable."; }
            else $message = create_investment($pdo, $invTable, $columns, $_POST);
        }
        if ($action === 'edit_investment') {
            $id = (int)($_POST['id'] ?? 0);
            if (!$invTable) { $message = "Table d'investissements introuvable."; }
            else $message = edit_investment($pdo, $invTable, $columns, $id, $_POST);
        }
        if ($action === 'delete_investment') {
            $id = (int)($_POST['id'] ?? 0);
            if (!$invTable) { $message = "Table d'investissements introuvable."; }
            else $message = delete_investment($pdo, $invTable, $id, $columns['idCol'] ?? 'id');
        }

        // investment updates (sales / expected / adjustments)
        if ($action === 'create_update') {
            $message = create_investment_update($pdo, $_POST);
        }
        if ($action === 'delete_update') {
            $id = (int)($_POST['id'] ?? 0);
            $message = delete_investment_update($pdo, $id);
        }
    } catch (Exception $e) {
        $message = 'Erreur SQL: ' . $e->getMessage();
    }

    // Store message in session flash and redirect
    if (!session_id()) session_start();
    $_SESSION['investments_message'] = $message;
    $redirect = $_POST['return_to'] ?? 'investments.php';
    header('Location: ' . $redirect);
    exit;
}

function popMessage(): ?string
{
    if (!session_id()) session_start();
    $m = $_SESSION['investments_message'] ?? null;
    if (isset($_SESSION['investments_message'])) unset($_SESSION['investments_message']);
    return $m;
}

?>