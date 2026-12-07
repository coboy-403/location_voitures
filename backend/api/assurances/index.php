<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../config/cors.php";
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";
require_once __DIR__ . "/../../controllers/AssuranceController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new AssuranceController($db);

    $method = $_SERVER["REQUEST_METHOD"];

    /*
    |--------------------------------------------------------------------------
    | POST + _method
    |--------------------------------------------------------------------------
    | Exemple:
    | _method=PUT
    | _method=DELETE
    |--------------------------------------------------------------------------
    */

    if ($method === "POST" && isset($_POST["_method"])) {
        $method = strtoupper(trim($_POST["_method"]));
    }

    switch ($method) {

        /*
        |--------------------------------------------------------------------------
        | GET
        |--------------------------------------------------------------------------
        */

        case "GET":

            if (isset($_GET["id"])) {

                $controller->show(
                    (int)$_GET["id"]
                );

            } else {

                $controller->index();

            }

            break;


        /*
        |--------------------------------------------------------------------------
        | POST
        |--------------------------------------------------------------------------
        | Ajouter une assurance
        |--------------------------------------------------------------------------
        */

        case "POST":

            $controller->store();

            break;


        /*
        |--------------------------------------------------------------------------
        | PUT
        |--------------------------------------------------------------------------
        | Modifier une assurance
        |--------------------------------------------------------------------------
        */

        case "PUT":

            if (empty($_POST["id"])) {
                errorResponse(
                    "ID assurance obligatoire."
                );
            }

            $controller->update(
                (int)$_POST["id"]
            );

            break;


        /*
        |--------------------------------------------------------------------------
        | DELETE
        |--------------------------------------------------------------------------
        | Supprimer une assurance
        |--------------------------------------------------------------------------
        */

        case "DELETE":

            if (empty($_POST["id"])) {
                errorResponse(
                    "ID assurance obligatoire."
                );
            }

            $controller->destroy(
                (int)$_POST["id"]
            );

            break;


        /*
        |--------------------------------------------------------------------------
        | Méthode inconnue
        |--------------------------------------------------------------------------
        */

        default:

            errorResponse(
                "Méthode non autorisée.",
                405
            );

            break;
    }

} catch (PDOException $e) {

    errorResponse(
        $e->getMessage(),
        500
    );

} catch (Exception $e) {

    errorResponse(
        $e->getMessage(),
        500
    );
}