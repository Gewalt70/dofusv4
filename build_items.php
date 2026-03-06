<?php

$inputFile = __DIR__ . "/data/items-clean.json";
$outputDir = __DIR__ . "/data/";

$json = json_decode(file_get_contents($inputFile), true);

$all = [];
$resources = [];
$equipment = [];
$consumables = [];
$search = [];

/*
fonction récursive pour trouver tous les items
*/
function extractItems($array, &$items)
{
    foreach ($array as $value) {

        if (is_array($value)) {

            if (isset($value["id"]) && isset($value["name"])) {
                $items[] = $value;
            }

            extractItems($value, $items);
        }
    }
}

$temp = [];
extractItems($json, $temp);

foreach ($temp as $item) {

    $id = $item["id"];

   $clean = [
        "id"=>$id,
        "name"=>$item["name"],
        "level"=>$item["level"],
        "type"=>$item["type"],
        "iconId"=>$item["iconId"],
        "effects"=>$item["effects"] ?? []
    ];

    $all[$id] = $clean;

    $search[$id] = $clean["name"];

    $superType = strtolower($clean["superType"] ?? "");

    if ($superType == "ressource") {
        $resources[$id] = $clean;
    }
    elseif ($superType == "équipement" || $superType == "equipement") {
        $equipment[$id] = $clean;
    }
    elseif ($superType == "consommable") {
        $consumables[$id] = $clean;
    }
}

file_put_contents($outputDir."items_all.json", json_encode($all, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outputDir."items_resources.json", json_encode($resources, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outputDir."items_equipment.json", json_encode($equipment, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outputDir."items_consumables.json", json_encode($consumables, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outputDir."items_search.json", json_encode($search, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "Total items : ".count($all).PHP_EOL;
echo "Ressources : ".count($resources).PHP_EOL;
echo "Equipements : ".count($equipment).PHP_EOL;
echo "Consommables : ".count($consumables).PHP_EOL;
?>