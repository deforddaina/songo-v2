<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$etatFile = __DIR__ . "/etat.json";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["ok" => false, "error" => "Données invalides"]);
    exit;
}

$action = $data["action"] ?? "";

// Nouvelle partie
if ($action === "nouveau") {
    $etat = [
        "board" => [
            "north" => [5,5,5,5,5,5,5],
            "south" => [5,5,5,5,5,5,5]
        ],
        "scores" => ["north" => 0, "south" => 0],
        "currentPlayer" => "south",
        "status" => "playing",
        "winner" => null,
        "reason" => null,
        "moveNumber" => 0
    ];
    file_put_contents($etatFile, json_encode($etat));
    echo json_encode(["ok" => true, "state" => $etat]);
    exit;
}

// Sauvegarder état
if ($action === "sauvegarder") {
    $etat = $data["state"] ?? null;
    if (!$etat) {
        echo json_encode(["ok" => false, "error" => "État invalide"]);
        exit;
    }
    file_put_contents($etatFile, json_encode($etat));
    echo json_encode(["ok" => true, "state" => $etat]);
    exit;
}

// Jouer un coup
if ($action === "jouer") {
    $etat = json_decode(file_get_contents($etatFile), true);
    if (!$etat) {
        echo json_encode(["ok" => false, "error" => "Aucune partie"]);
        exit;
    }
    $player = $data["player"] ?? "";
    $pitIndex = $data["pitIndex"] ?? -1;
    if ($player !== $etat["currentPlayer"]) {
        echo json_encode(["ok" => false, "error" => "Pas ton tour"]);
        exit;
    }
    $etat["lastMove"] = [
        "player" => $player,
        "pitIndex" => $pitIndex
    ];
    file_put_contents($etatFile, json_encode($etat));
    echo json_encode(["ok" => true, "state" => $etat]);
    exit;
}

echo json_encode(["ok" => false, "error" => "Action inconnue"]);
?>