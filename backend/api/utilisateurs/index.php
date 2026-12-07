<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";
require_once "../../controllers/UtilisateurController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new UtilisateurController($db);

    switch ($_SERVER['REQUEST_METHOD']) {

        /*
        |--------------------------------------------------------------------------
        | GET
        |--------------------------------------------------------------------------
        */

        case "GET":

            if (isset($_GET['id'])) {

                $controller->show(
                    (int)$_GET['id']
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

            if (
                isset($_POST['action']) &&
                $_POST['action'] === "login"
            ) {

                $controller->login();

            } elseif (
                isset($_POST['action']) &&
                $_POST['action'] === "update"
            ) {

                if (!isset($_POST['id'])) {
                    errorResponse(
                        "ID utilisateur obligatoire."
                    );
                }

                $controller->update(
                    (int)$_POST['id']
                );

            } elseif (
                isset($_POST['action']) &&
                $_POST['action'] === "delete"
            ) {

                if (!isset($_POST['id'])) {
                    errorResponse(
                        "ID utilisateur obligatoire."
                    );
                }

                $controller->destroy(
                    (int)$_POST['id']
                );

            } else {

                $controller->store();

            }

            break;


        /*
        |--------------------------------------------------------------------------
        | PUT
        |--------------------------------------------------------------------------
        */

        case "PUT":

            parse_str(
                file_get_contents("php://input"),
                $_PUT
            );

            if (
                !isset($_PUT['id']) ||
                empty($_PUT['id'])
            ) {
                errorResponse(
                    "ID utilisateur obligatoire."
                );
            }

            $_POST = $_PUT;

            $controller->update(
                (int)$_PUT['id']
            );

            break;


        /*
        |--------------------------------------------------------------------------
        | DELETE
        |--------------------------------------------------------------------------
        */

        case "DELETE":

            if (
                isset($_GET['id']) &&
                !empty($_GET['id'])
            ) {

                $controller->destroy(
                    (int)$_GET['id']
                );

            } else {

                errorResponse(
                    "ID utilisateur obligatoire."
                );

            }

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
    }

} catch (PDOException $e) {

    errorResponse(
        $e->getMessage(),
        500
    );
}