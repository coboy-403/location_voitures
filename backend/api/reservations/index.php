<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";
require_once "../../middleware/auth.php";
require_once "../../controllers/ReservationController.php";

try {

    $database = new Database();

    $db = $database->getConnection();

    $controller =
        new ReservationController($db);


    switch ($_SERVER['REQUEST_METHOD']) {

        /*
        |--------------------------------------------------------------------------
        | GET
        |--------------------------------------------------------------------------
        */

        case "GET":

            if (isset($_GET['mine'])) {

                $controller->myReservations();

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

            $action =
                $_POST['action'] ?? null;

            $id =
                $_POST['id'] ?? null;


            switch ($action) {

                /*
                |--------------------------------------------------------------------------
                | CONFIRM
                |--------------------------------------------------------------------------
                */

                case "confirm":

                    if (!$id) {

                        errorResponse(
                            "ID de réservation manquant.",
                            400
                        );

                        return;
                    }

                    $controller->confirm(
                        (int) $id
                    );

                    break;


                /*
                |--------------------------------------------------------------------------
                | REJECT
                |--------------------------------------------------------------------------
                */

                case "reject":

                    if (!$id) {

                        errorResponse(
                            "ID de réservation manquant.",
                            400
                        );

                        return;
                    }

                    $controller->reject(
                        (int) $id
                    );

                    break;


                /*
                |--------------------------------------------------------------------------
                | CANCEL
                |--------------------------------------------------------------------------
                */

                case "cancel":

                    if (!$id) {

                        errorResponse(
                            "ID de réservation manquant.",
                            400
                        );

                        return;
                    }

                    $controller->cancel(
                        (int) $id
                    );

                    break;


                /*
                |--------------------------------------------------------------------------
                | CREATE
                |--------------------------------------------------------------------------
                */

                default:

                    $controller->store();

                    break;
            }

            break;


        /*
        |--------------------------------------------------------------------------
        | OTHER METHODS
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