<?php

header(
    'Content-Type: application/json; charset=utf-8'
);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/LocationController.php';


try {

    /* =====================================================
       DATABASE
    ===================================================== */

    $database =
        new Database();

    $db =
        $database->getConnection();


    /* =====================================================
       CONTROLLER
    ===================================================== */

    $controller =
        new LocationController($db);


    /* =====================================================
       METHOD
    ===================================================== */

    $method =
        $_SERVER['REQUEST_METHOD'];


    /* =====================================================
       GET
    ===================================================== */

    if ($method === 'GET') {

        /*
         * GET /locations/
         */

        if (
            empty($_GET['id'])
        ) {

            $data =
                $controller->index();

            echo json_encode([
                'success' => true,
                'data' => $data
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        /*
         * GET /locations/?id=1
         */

        $id =
            (int) $_GET['id'];


        if ($id <= 0) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'ID invalide.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        $data =
            $controller->show($id);


        if (!$data) {

            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Location introuvable.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        echo json_encode([
            'success' => true,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }


    /* =====================================================
       POST
    ===================================================== */

    if ($method === 'POST') {

        $action =
            $_POST['action'] ?? '';


        $id =
            (int) (
                $_POST['id_location']
                ??
                $_POST['id']
                ??
                0
            );


        if ($id <= 0) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' =>
                    'ID de location invalide.'
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        /* =================================================
           RETOUR
        ================================================= */

        if ($action === 'retour') {

            $kilometrageRetour =
                isset(
                    $_POST['kilometrage_retour']
                )
                &&
                $_POST['kilometrage_retour'] !== ''
                    ?
                    (int)
                    $_POST['kilometrage_retour']
                    :
                    null;


            $controller->returnLocation(
                $id,
                $kilometrageRetour
            );


            echo json_encode([
                'success' => true,
                'message' =>
                    'Retour enregistré avec succès.',
                'data' => [
                    'id_location' => $id
                ]
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        /* =================================================
           ENTRETIEN
        ================================================= */

        if ($action === 'entretien') {

            $controller->maintenance(
                $id
            );


            echo json_encode([
                'success' => true,
                'message' =>
                    'Le véhicule a été envoyé en entretien.',
                'data' => [
                    'id_location' => $id
                ]
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }


        /* =================================================
           UNKNOWN ACTION
        ================================================= */

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' =>
                'Action inconnue.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }


    /* =====================================================
       METHOD NOT ALLOWED
    ===================================================== */

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' =>
            'Méthode HTTP non autorisée.'
    ], JSON_UNESCAPED_UNICODE);


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}