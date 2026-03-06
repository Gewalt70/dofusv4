<?php

$EFFECT_MAP = [

  // ===== PA / PM / PO =====
  111 => ["name" => "PA", "percent" => false],
  128 => ["name" => "PM", "percent" => false],
  117 => ["name" => "Portée", "percent" => false],
  182 => ["name" => "Invocation", "percent" => false],

  // ===== CARACTÉRISTIQUES =====
  125 => ["name" => "Vitalité", "percent" => false],
  124 => ["name" => "Sagesse", "percent" => false],
  118 => ["name" => "Force", "percent" => false],
  119 => ["name" => "Agilité", "percent" => false],
  123 => ["name" => "Chance", "percent" => false],
  126 => ["name" => "Intelligence", "percent" => false],
  138 => ["name" => "Puissance", "percent" => false],

  157 => ["name" => "Force", "percent" => false], // Force négative

  // ===== COUPS CRITIQUES =====
  115 => ["name" => "Coups Critiques", "percent" => true],
  418 => ["name" => "Dommages Critiques", "percent" => false],
  421 => ["name" => "Résistances Critiques", "percent" => false],
  171 => ["name" => "Coups Critiques", "percent" => true],

  // ===== DOMMAGES =====
  112 => ["name" => "Dommages %", "percent" => true],
  138 => ["name" => "Puissance", "percent" => false],

  430 => ["name" => "Dommages Neutre", "percent" => false],
  422 => ["name" => "Dommages Terre", "percent" => false],
  424 => ["name" => "Dommages Feu", "percent" => false],
  426 => ["name" => "Dommages Eau", "percent" => false],
  428 => ["name" => "Dommages Air", "percent" => false],

  275 => ["name" => "Dommages Mêlée", "percent" => true],
  276 => ["name" => "Dommages Distance", "percent" => true],

  // ===== RÉSISTANCES % =====
  210 => ["name" => "Résistance Terre", "percent" => true],
  211 => ["name" => "Résistance Eau", "percent" => true],
  212 => ["name" => "Résistance Air", "percent" => true],
  213 => ["name" => "Résistance Feu", "percent" => true],
  214 => ["name" => "Résistance Neutre", "percent" => true],
  420 => ["name" => "Résistance Critique", "percent" => false],

  // ===== RÉSISTANCES FIXES =====
  240 => ["name" => "Résistance Terre", "percent" => false],
  241 => ["name" => "Résistance Feu", "percent" => false],
  242 => ["name" => "Résistance Air", "percent" => false],
  243 => ["name" => "Résistance Eau", "percent" => false],
  244 => ["name" => "Résistance Neutre", "percent" => false],

  416 => ["name" => "Résistance Poussée", "percent" => false],
  423 => ["name" => "Résistance Poussée %", "percent" => true],

  // ===== TACLE / FUITE =====
  753 => ["name" => "Tacle", "percent" => false],
  752 => ["name" => "Fuite", "percent" => false],

  // ===== RETRAITS / ESQUIVES =====
  410 => ["name" => "Retrait PA", "percent" => false],
  159 => ["name" => "Retrait PM", "percent" => false],
  160 => ["name" => "Esquive PA", "percent" => false],
  162 => ["name" => "Esquive PM", "percent" => false],

  // ===== PROSPECTION / PODS =====
  176 => ["name" => "Prospection", "percent" => false],
  48  => ["name" => "Pods", "percent" => false],

  // ===== SOINS / BOUCLIER =====
  178 => ["name" => "Soins", "percent" => false],
  220 => ["name" => "Bouclier", "percent" => false],

  // ===== DOMMAGES SPÉCIAUX =====
  405 => ["name" => "Dommages Poussée", "percent" => false],
  406 => ["name" => "Dommages Poussée %", "percent" => true],

  // ===== INITIATIVE =====
  174 => ["name" => "Initiative", "percent" => false],
  175 => ["name" => "Initiative", "percent" => false], // Initiative négative
];
?>