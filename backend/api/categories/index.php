<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";
require_once __DIR__ . "/../../controllers/CategorieController.php";

$database = new Database();
$db = $database->getConnection();

$controller = new CategorieController($db);

$method = $_SERVER["REQUEST_METHOD"];

/*
|--------------------------------------------------------------------------
| Support POST + _method
|--------------------------------------------------------------------------
*/
if ($method === "POST" && isset($_POST["_method"])) {
    $method = strtoupper($_POST["_method"]);
}

switch ($method) {

    /*
    |--------------------------------------------------------------------------
    | GET
    |--------------------------------------------------------------------------
    */
    case "GET":

        if (isset($_GET["id"])) {
            $controller->show($_GET["id"]);
        } else {
            $controller->index();
        }

        break;

    /*
    |--------------------------------------------------------------------------
    | POST
    |--------------------------------------------------------------------------
    */
    case "POST":

        $controller->store();

        break;

    /*
    |--------------------------------------------------------------------------
    | PUT
    |--------------------------------------------------------------------------
    */
    case "PUT":

        if (empty($_POST["id"])) {
            errorResponse("ID obligatoire.");
        }

        $controller->update($_POST["id"]);

        break;

    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */
    case "DELETE":

        if (empty($_POST["id"])) {
            errorResponse("ID obligatoire.");
        }

        $controller->destroy($_POST["id"]);

        break;

    /*
    |--------------------------------------------------------------------------
    | Méthode non autorisée
    |--------------------------------------------------------------------------
    */
    default:

        errorResponse("Méthode non autorisée.", 405);

        break;
}