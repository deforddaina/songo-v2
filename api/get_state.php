<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$etatFile = __DIR__ . "/etat.json";

if (!file_exists($etatFile)) {
    echo json_encode(["ok" => false, "error" => "Aucune partie"]);
    exit;
}

$contenu = file_get_contents($etatFile);
$etat = json_decode($contenu, true);

if (!$etat || empty($etat)) {
    echo json_encode(["ok" => false, "error" => "Partie non démarrée"]);
    exit;
}

echo json_encode(["ok" => true, "state" => $etat]);
?>