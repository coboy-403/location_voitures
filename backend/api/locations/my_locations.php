<?php

session_start();


/*
|--------------------------------------------------------------------------
| HEADERS
|--------------------------------------------------------------------------
*/

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");


/*
|--------------------------------------------------------------------------
| OPTIONS
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "message" => "OPTIONS OK",
        "data" => null
    ], JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| REQUIRE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";
require_once __DIR__ . "/../../models/Location.php";


/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
*/

try {

    /*
    |--------------------------------------------------------------------------
    | CHECK SESSION
    |--------------------------------------------------------------------------
    */

    $idUtilisateur =
        $_SESSION['id_utilisateur']
        ?? $_SESSION['user_id']
        ?? null;


    if (!$idUtilisateur) {

        errorResponse(
            "Utilisateur non connecté.",
            401
        );

        exit;
    }


    $idUtilisateur =
        (int)$idUtilisateur;


    /*
    |--------------------------------------------------------------------------
    | CHECK ROLE
    |--------------------------------------------------------------------------
    */

    $role =
        strtoupper(
            $_SESSION['role']
            ?? $_SESSION['type']
            ?? ''
        );


    if ($role !== 'CLIENT') {

        errorResponse(
            "Accès réservé au client.",
            403
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | DATABASE
    |--------------------------------------------------------------------------
    */

    $database =
        new Database();


    $db =
        $database->getConnection();


    /*
    |--------------------------------------------------------------------------
    | GET CLIENT ID
    |--------------------------------------------------------------------------
    */

    $stmt =
        $db->prepare("
            SELECT id_client
            FROM Client
            WHERE id_utilisateur = ?
            LIMIT 1
        ");


    $stmt->execute([
        $idUtilisateur
    ]);


    $client =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (!$client) {

        errorResponse(
            "Profil client introuvable.",
            404
        );

        exit;
    }


    $idClient =
        (int)$client['id_client'];


    /*
    |--------------------------------------------------------------------------
    | GET LOCATIONS
    |--------------------------------------------------------------------------
    */

    $location =
        new Location($db);


    $locations =
        $location->getByClientId(
            $idClient
        );


    /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

    successResponse(
        "Locations du client récupérées avec succès.",
        $locations
    );


} catch (PDOException $e) {

    errorResponse(
        "Erreur SQL : " .
        $e->getMessage(),
        500
    );


} catch (Throwable $e) {

    errorResponse(
        $e->getMessage(),
        500
    );
}