<?php

$items = json_decode(
    file_get_contents(__DIR__."/data/items_all.json"),
    true
);

$search = [];

foreach($items as $item){

    if(!isset($item["id"]) || !isset($item["name"])) continue;

    $search[$item["id"]] = [
        "name" => $item["name"],
        "iconId" => $item["iconId"] ?? 0
    ];

}

file_put_contents(
    __DIR__."/data/items_search.json",
    json_encode($search, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo "items_search.json généré : ".count($search)." items";