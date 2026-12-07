<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";
require_once "../../controllers/EntretienController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new EntretienController($db);

    $method = $_SERVER["REQUEST_METHOD"];

    /*
    |--------------------------------------------------------------------------
    | Support POST + _method
    |--------------------------------------------------------------------------
    */

    if (
        $method === "POST" &&
        isset($_POST["_method"])
    ) {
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

                $controller->show(
                    (int)$_GET["id"]
                );

            } elseif (isset($_GET["id_vehicule"])) {

                $controller->byVehicule(
                    (int)$_GET["id_vehicule"]
                );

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

            $controller->update(
                (int)$_POST["id"]
            );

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