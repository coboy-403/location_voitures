<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";
require_once __DIR__ . "/../../controllers/AnalyseIAController.php";

$database = new Database();
$db = $database->getConnection();

$controller = new AnalyseIAController($db);

$method = $_SERVER["REQUEST_METHOD"];

/*
|--------------------------------------------------------------------------
| Method Override
|--------------------------------------------------------------------------
| Permettre :
| POST + _method=PUT
| POST + _method=DELETE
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
    | GET /backend/api/analyses/
    | GET /backend/api/analyses/?id=4
    |--------------------------------------------------------------------------
    */

    case "GET":

        if (isset($_GET["id"]) && !empty($_GET["id"])) {

            $controller->show(
                (int) $_GET["id"]
            );

        } else {

            $controller->index();

        }

        break;


    /*
    |--------------------------------------------------------------------------
    | POST
    |--------------------------------------------------------------------------
    | POST normal     -> création manuelle
    | POST action=analyse -> lancer analyse IA
    |--------------------------------------------------------------------------
    */

    case "POST":

        if (
            isset($_POST["action"]) &&
            $_POST["action"] === "analyse"
        ) {

            $controller->runAnalysis();

        } else {

            $controller->store();

        }

        break;


    /*
    |--------------------------------------------------------------------------
    | PUT
    |--------------------------------------------------------------------------
    | POST + _method=PUT
    |--------------------------------------------------------------------------
    */

    case "PUT":

        if (
            !isset($_POST["id"]) ||
            empty($_POST["id"])
        ) {

            errorResponse(
                "ID obligatoire.",
                400
            );

        }

        $controller->update(
            (int) $_POST["id"]
        );

        break;


    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    | POST + _method=DELETE
    |--------------------------------------------------------------------------
    */

    case "DELETE":

        if (
            !isset($_POST["id"]) ||
            empty($_POST["id"])
        ) {

            errorResponse(
                "ID obligatoire.",
                400
            );

        }

        $controller->destroy(
            (int) $_POST["id"]
        );

        break;


    /*
    |--------------------------------------------------------------------------
    | Méthode non autorisée
    |--------------------------------------------------------------------------
    */

    default:

        errorResponse(
            "Méthode non autorisée.",
            405
        );

        break;
}