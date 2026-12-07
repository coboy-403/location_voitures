<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";
require_once "../../controllers/PaiementController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new PaiementController($db);

    switch ($_SERVER['REQUEST_METHOD']) {

        /*
        |--------------------------------------------------------------------------
        | GET
        |--------------------------------------------------------------------------
        */

        case "GET":

            // GET /paiements/
            if (!isset($_GET['id']) && !isset($_GET['location'])) {

                $controller->index();

            }
            // GET /paiements/?id=1
            elseif (isset($_GET['id'])) {

                $controller->show(
                    (int)$_GET['id']
                );

            }
            // GET /paiements/?location=1
            elseif (isset($_GET['location'])) {

                $controller->byLocation(
                    (int)$_GET['location']
                );

            }

            break;


        /*
        |--------------------------------------------------------------------------
        | POST
        |--------------------------------------------------------------------------
        */

        case "POST":

            // Ajouter paiement
            if (
                isset($_POST['action']) &&
                $_POST['action'] === "create"
            ) {

                $controller->store();

            }

            // Modifier paiement
            elseif (
                isset($_POST['action']) &&
                $_POST['action'] === "update"
            ) {

                if (!isset($_POST['id'])) {

                    errorResponse(
                        "ID paiement obligatoire."
                    );

                }

                $controller->update(
                    (int)$_POST['id']
                );

            }

            else {

                errorResponse(
                    "Action inconnue."
                );

            }

            break;


        /*
        |--------------------------------------------------------------------------
        | DELETE
        |--------------------------------------------------------------------------
        */

        case "DELETE":

            if (!isset($_GET['id'])) {

                errorResponse(
                    "ID paiement obligatoire."
                );

            }

            $controller->destroy(
                (int)$_GET['id']
            );

            break;


        /*
        |--------------------------------------------------------------------------
        | AUTRES METHODES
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