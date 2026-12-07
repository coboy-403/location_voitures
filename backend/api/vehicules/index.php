<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../controllers/VehiculeController.php";

try {

    $database = new Database();
    $db = $database->getConnection();

    $controller = new VehiculeController($db);

    switch ($_SERVER['REQUEST_METHOD']) {

        /* =====================================================
           GET
           PUBLIC
           accueil.html يمكنها تجيب السيارات بلا login
        ===================================================== */

        case "GET":

            if (isset($_GET['id'])) {

                $controller->show($_GET['id']);

            } else {

                $controller->index();

            }

            break;


        /* =====================================================
           POST
           ADMIN ONLY
        ===================================================== */

        case "POST":

            require_once "../../middleware/auth.php";
            require_once "../../middleware/admin.php";

            if (
                isset($_POST['_method']) &&
                strtoupper($_POST['_method']) === "PUT"
            ) {

                if (!isset($_POST['id'])) {
                    errorResponse(
                        "ID du véhicule obligatoire."
                    );
                }

                $controller->update($_POST['id']);

            } else {

                $controller->store();

            }

            break;


        /* =====================================================
           DELETE
           ADMIN ONLY
        ===================================================== */

        case "DELETE":

            require_once "../../middleware/auth.php";
            require_once "../../middleware/admin.php";

            if (!isset($_GET['id'])) {

                errorResponse(
                    "ID du véhicule obligatoire."
                );

            }

            $controller->destroy(
                $_GET['id']
            );

            break;


        /* =====================================================
           METHOD NOT ALLOWED
        ===================================================== */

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