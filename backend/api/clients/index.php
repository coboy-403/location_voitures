<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";
require_once "../../controllers/ClientController.php";


$database = new Database();
$db = $database->getConnection();

$controller = new ClientController($db);


/*
|--------------------------------------------------------------------------
| METHOD
|--------------------------------------------------------------------------
*/

$method = strtoupper(
    $_SERVER["REQUEST_METHOD"] ?? "GET"
);


/*
|--------------------------------------------------------------------------
| ID
|--------------------------------------------------------------------------
*/

$id = null;

if (
    isset($_GET["id"]) &&
    is_numeric($_GET["id"])
) {
    $id = (int)$_GET["id"];
}


/*
|--------------------------------------------------------------------------
| ROUTES
|--------------------------------------------------------------------------
*/

switch ($method) {


    /*
    |--------------------------------------------------------------------------
    | GET
    |--------------------------------------------------------------------------
    */

    case "GET":

        /*
        |----------------------------------------------------------------------
        | CLIENT CONNECTÉ → MON PROFIL
        |----------------------------------------------------------------------
        */

        if (
            isset($_SESSION["logged_in"]) &&
            $_SESSION["logged_in"] === true &&
            isset($_SESSION["id_utilisateur"])
        ) {

            $controller->myProfile();

            break;
        }


        /*
        |----------------------------------------------------------------------
        | ADMIN → CLIENT PAR ID
        |----------------------------------------------------------------------
        */

        if ($id !== null && $id > 0) {

            $controller->show($id);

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

        /*
        |----------------------------------------------------------------------
        | CLIENT CONNECTÉ → MON PROFIL
        |----------------------------------------------------------------------
        */

        if (
            isset($_SESSION["logged_in"]) &&
            $_SESSION["logged_in"] === true &&
            isset($_SESSION["id_utilisateur"])
        ) {

            $controller->updateMyProfile();

            break;
        }


        /*
        |----------------------------------------------------------------------
        | DELETE VIA POST
        |----------------------------------------------------------------------
        */

        if (
            isset($_POST["action"]) &&
            $_POST["action"] === "delete"
        ) {

            if (
                !isset($_POST["id"]) ||
                !is_numeric($_POST["id"]) ||
                (int)$_POST["id"] <= 0
            ) {

                errorResponse(
                    "ID du client obligatoire.",
                    400
                );

                break;
            }

            $controller->destroy(
                (int)$_POST["id"]
            );

            break;
        }


        /*
        |----------------------------------------------------------------------
        | UPDATE VIA POST + _method
        |----------------------------------------------------------------------
        */

        if (
            isset($_POST["_method"]) &&
            strtoupper(
                trim($_POST["_method"])
            ) === "PUT"
        ) {

            if (
                !isset($_POST["id"]) ||
                !is_numeric($_POST["id"]) ||
                (int)$_POST["id"] <= 0
            ) {

                errorResponse(
                    "ID du client obligatoire.",
                    400
                );

                break;
            }

            $controller->update(
                (int)$_POST["id"]
            );

            break;
        }


        /*
        |----------------------------------------------------------------------
        | CREATE
        |----------------------------------------------------------------------
        */

        $controller->store();

        break;


    /*
    |--------------------------------------------------------------------------
    | PUT
    |--------------------------------------------------------------------------
    */

    case "PUT":

        /*
        |----------------------------------------------------------------------
        | CLIENT CONNECTÉ → MODIFIER MON PROFIL
        |----------------------------------------------------------------------
        */

        if (
            isset($_SESSION["logged_in"]) &&
            $_SESSION["logged_in"] === true &&
            isset($_SESSION["id_utilisateur"])
        ) {

            $controller->updateMyProfile();

            break;
        }


        /*
        |----------------------------------------------------------------------
        | ADMIN → MODIFIER CLIENT
        |----------------------------------------------------------------------
        */

        if (
            $id === null ||
            $id <= 0
        ) {

            errorResponse(
                "ID du client obligatoire.",
                400
            );

            break;
        }

        $controller->update($id);

        break;


    /*
    |--------------------------------------------------------------------------
    | PATCH
    |--------------------------------------------------------------------------
    */

    case "PATCH":

        /*
        |----------------------------------------------------------------------
        | CLIENT CONNECTÉ → MODIFIER MON PROFIL
        |----------------------------------------------------------------------
        */

        if (
            isset($_SESSION["logged_in"]) &&
            $_SESSION["logged_in"] === true &&
            isset($_SESSION["id_utilisateur"])
        ) {

            $controller->updateMyProfile();

            break;
        }


        /*
        |----------------------------------------------------------------------
        | ADMIN → MODIFIER CLIENT
        |----------------------------------------------------------------------
        */

        if (
            $id === null ||
            $id <= 0
        ) {

            errorResponse(
                "ID du client obligatoire.",
                400
            );

            break;
        }

        $controller->update($id);

        break;


    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    case "DELETE":

        if (
            $id === null ||
            $id <= 0
        ) {

            errorResponse(
                "ID du client obligatoire.",
                400
            );

            break;
        }

        $controller->destroy($id);

        break;


    /*
    |--------------------------------------------------------------------------
    | DEFAULT
    |--------------------------------------------------------------------------
    */

    default:

        errorResponse(
            "Méthode non autorisée.",
            405
        );

        break;
}