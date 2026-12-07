<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../../config/cors.php";
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";
require_once __DIR__ . "/../../controllers/DegatController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new DegatController($db);

    $method = $_SERVER["REQUEST_METHOD"];

    /*
    |--------------------------------------------------------------------------
    | Support POST + _method
    |--------------------------------------------------------------------------
    */

    if ($method === "POST" && isset($_POST["_method"])) {
        $method = strtoupper($_POST["_method"]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET
    |--------------------------------------------------------------------------
    */

    if ($method === "GET") {

        // GET ?id=1
        if (isset($_GET["id"])) {

            $controller->show(
                (int)$_GET["id"]
            );

        }

        // GET ?id_location=1
        elseif (isset($_GET["id_location"])) {

            $controller->byLocation(
                (int)$_GET["id_location"]
            );

        }

        // GET all
        else {

            $controller->index();

        }

    }

    /*
    |--------------------------------------------------------------------------
    | POST
    |--------------------------------------------------------------------------
    */

    elseif ($method === "POST") {

        $controller->store();

    }

    /*
    |--------------------------------------------------------------------------
    | PUT
    |--------------------------------------------------------------------------
    */

    elseif ($method === "PUT") {

        if (empty($_POST["id"])) {

            errorResponse(
                "ID obligatoire."
            );

        }

        $controller->update(
            (int)$_POST["id"]
        );

    }

    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    elseif ($method === "DELETE") {

        if (empty($_POST["id"])) {

            errorResponse(
                "ID obligatoire."
            );

        }

        $controller->destroy(
            (int)$_POST["id"]
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Method not allowed
    |--------------------------------------------------------------------------
    */

    else {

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
