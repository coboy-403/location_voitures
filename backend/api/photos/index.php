<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../config/cors.php";
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";
require_once __DIR__ . "/../../controllers/PhotoController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new PhotoController($db);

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

    /*
    |--------------------------------------------------------------------------
    | GET
    |--------------------------------------------------------------------------
    */

    switch ($method) {

        case "GET":

            /*
            | GET /photos
            | GET /photos?id=1
            | GET /photos?location=1
            */

            if (isset($_GET["id"])) {

                $controller->show(
                    (int) $_GET["id"]
                );

            } elseif (isset($_GET["id_location"])) {

                $controller->byLocation(
                    (int) $_GET["id_location"]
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

                errorResponse(
                    "ID obligatoire."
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
        */

        case "DELETE":

            if (empty($_POST["id"])) {

                errorResponse(
                    "ID obligatoire."
                );

            }

            $controller->destroy(
                (int) $_POST["id"]
            );

            break;


        /*
        |--------------------------------------------------------------------------
        | METHOD NOT ALLOWED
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

} catch (Throwable $e) {

    errorResponse(
        $e->getMessage(),
        500
    );
}