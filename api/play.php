<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . "/moteur.php";

$etatFile = __DIR__ . "/etat.json";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["ok" => false, "error" => "Données invalides"]);
    exit;
}

$action = $data["action"] ?? "";

// ============ NOUVELLE PARTIE ============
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

// ============ JOUER UN COUP ============
if ($action === "jouer") {
    $etat = json_decode(
        file_get_contents($etatFile), true
    );

    if (!$etat) {
        echo json_encode([
            "ok" => false,
            "error" => "Aucune partie en cours"
        ]);
        exit;
    }

    $player = $data["player"] ?? "";
    $pitIndex = intval($data["pitIndex"] ?? -1);

    // Vérifier que c'est le bon joueur
    if ($player !== $etat["currentPlayer"]) {
        echo json_encode([
            "ok" => false,
            "error" => "Ce n'est pas ton tour"
        ]);
        exit;
    }

    // Appliquer le coup via le moteur PHP
    $ok = applyMove($etat, $pitIndex);

    if (!$ok) {
        echo json_encode([
            "ok" => false,
            "error" => "Coup interdit"
        ]);
        exit;
    }

    // Sauvegarder le nouvel état
    file_put_contents($etatFile, json_encode($etat));
    echo json_encode(["ok" => true, "state" => $etat]);
    exit;
}

// ============ RECUPERER ETAT ============
if ($action === "etat") {
    if (!file_exists($etatFile)) {
        echo json_encode([
            "ok" => false,
            "error" => "Aucune partie"
        ]);
        exit;
    }
    $etat = json_decode(
        file_get_contents($etatFile), true
    );
    echo json_encode(["ok" => true, "state" => $etat]);
    exit;
}

echo json_encode([
    "ok" => false,
    "error" => "Action inconnue"
]);
?>