<style>

body{
  font-family: Arial, sans-serif;
  background:#1b1208;
  color:#fff;
  margin:0;
  padding:40px;
}

.container{
  max-width:900px;
  margin:auto;
}

.card{
  background:#2c1f13;
  border-radius:10px;
  padding:25px;
  box-shadow:0 0 15px rgba(0,0,0,0.5);
}

.header{
  display:flex;
  gap:20px;
  align-items:center;
  border-bottom:1px solid #3d2b1a;
  padding-bottom:15px;
  margin-bottom:20px;
}

.item-icon{
  width:80px;
}

.item-title{
  font-size:26px;
  font-weight:bold;
}

.meta{
  color:#d7b88a;
  margin-top:5px;
}

.stats{
  margin-top:15px;
}

.stat{
  display:flex;
  align-items:center;
  gap:8px;
  margin:4px 0;
  font-size:15px;
}

.stat-icon{
  width:18px;
  height:18px;
}

.pos{ color:#6ee06e; }
.neg{ color:#ff6a6a; }

.section-title{
  margin-top:20px;
  font-size:18px;
  border-bottom:1px solid #3d2b1a;
  padding-bottom:5px;
}

.back{
  margin-bottom:20px;
  display:inline-block;
  color:#d7b88a;
  text-decoration:none;
}

.back:hover{
  text-decoration:underline;
}

</style>
<?php
    include("../inc/effects.php");

    $items = json_decode(file_get_contents("../data/items_all.json"),true);
    //$monsters = json_decode(file_get_contents("../data/monsters.json"),true);

    $id = $_GET["id"] ?? null;

    if(!$id || !isset($items[$id])){
        die("Objet introuvable");
    }

    $item = $items[$id];

    function formatEffect($effect, $EFFECT_MAP){

    $effectId = $effect["effectId"];

    if(!isset($EFFECT_MAP[$effectId])) return "";

    $effectData = $EFFECT_MAP[$effectId];

    $from = $effect["from"] ?? 0;
    $to = $effect["to"] ?? 0;

    $value = ($to != 0) ? "$from à $to" : "$from";

    $isNegative = $from < 0;
    $sign = $isNegative ? "" : "+";
    $percent = $effectData["percent"] ? "%" : "";

    $color = $isNegative ? "neg" : "pos";

    return '
    <div class="stat '.$color.'">
        <img src="../icons/'.$effectId.'.png" class="stat-icon">
        '.$sign.$value.$percent.' '.$effectData["name"].'
    </div>';
}
?>


    <div class="container">
        <a href="../index.php" class="back">← Retour recherche</a>
            <div class="card">
                <div class="header">
                    <img src="https://api.dofusdb.fr/img/items/<?= $item["iconId"] ?>.png" class="item-icon">
                        <div>
                            <div class="item-title"><?= $item["name"] ?></div>
                                <div class="meta">Niveau <?= $item["level"] ?> • <?= $item["type"] ?></div>

<?php 
if(!empty($item["itemSet"])): ?>
<div class="meta">
Panoplie : <?= $item["itemSet"] ?>
</div>
<?php endif; ?>

</div>

</div>

<div class="section-title">Stats</div>

<div class="stats">

<?php
foreach ($item["effects"] as $effect){
 echo formatEffect($effect,$EFFECT_MAP);
}
?>

</div>

<?php if(!empty($item["description"])): ?>

<div class="section-title">Description</div>

<p><?= $item["description"] ?></p>

<?php endif; ?>

</div>
</div>
