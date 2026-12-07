<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";

header("Content-Type: application/json; charset=UTF-8");


/*
|--------------------------------------------------------------------------
| DATABASE
|--------------------------------------------------------------------------
*/

try {

    $database = new Database();
    $db = $database->getConnection();

} catch (Exception $e) {

    errorResponse(
        "Erreur de connexion à la base de données.",
        500
    );
}


/*
|--------------------------------------------------------------------------
| METHOD
|--------------------------------------------------------------------------
*/

$method = $_SERVER['REQUEST_METHOD'];


/*
|--------------------------------------------------------------------------
| GET
| Liste des photos d'un véhicule
|
| /photo_vehicule/?id_vehicule=4
|--------------------------------------------------------------------------
*/

if ($method === 'GET') {

    $id_vehicule = $_GET['id_vehicule'] ?? '';

    if (!is_numeric($id_vehicule)) {

        errorResponse(
            "ID véhicule invalide."
        );
    }

    try {

        $sql = "
            SELECT
                id_photo_vehicule,
                id_vehicule,
                nom_fichier,
                chemin,
                date_photo
            FROM photo_vehicule
            WHERE id_vehicule = ?
            ORDER BY id_photo_vehicule ASC
        ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            $id_vehicule
        ]);

        $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);


        successResponse(
            "Liste des photos.",
            $photos
        );


    } catch (PDOException $e) {

        error_log($e->getMessage());

        errorResponse(
            "Erreur lors de la récupération des photos.",
            500
        );
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| POST
| Ajouter une photo
|
| POST multipart/form-data
|
| id_vehicule
| photo
|--------------------------------------------------------------------------
*/

if ($method === 'POST') {

    $id_vehicule = $_POST['id_vehicule'] ?? '';

    if (!is_numeric($id_vehicule)) {

        errorResponse(
            "ID véhicule invalide."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier véhicule
    |--------------------------------------------------------------------------
    */

    $stmt = $db->prepare(
        "SELECT id_vehicule
         FROM vehicule
         WHERE id_vehicule = ?
         LIMIT 1"
    );

    $stmt->execute([
        $id_vehicule
    ]);

    if (!$stmt->fetch()) {

        errorResponse(
            "Véhicule introuvable.",
            404
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier fichier
    |--------------------------------------------------------------------------
    */

    if (
        !isset($_FILES['photo']) ||
        $_FILES['photo']['error'] !== UPLOAD_ERR_OK
    ) {

        errorResponse(
            "Aucune photo valide reçue."
        );
    }


    $file = $_FILES['photo'];


    /*
    |--------------------------------------------------------------------------
    | Extensions autorisées
    |--------------------------------------------------------------------------
    */

    $allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'webp'
    ];


    $extension = strtolower(
        pathinfo(
            $file['name'],
            PATHINFO_EXTENSION
        )
    );


    if (!in_array(
        $extension,
        $allowedExtensions
    )) {

        errorResponse(
            "Format de photo non autorisé."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Taille max : 5 MB
    |--------------------------------------------------------------------------
    */

    if ($file['size'] > 5 * 1024 * 1024) {

        errorResponse(
            "La photo ne doit pas dépasser 5 MB."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Dossier
    |--------------------------------------------------------------------------
    */

    $uploadDirectory =
        __DIR__
        . "/../../uploads/vehicules/"
        . $id_vehicule
        . "/";


    if (!is_dir($uploadDirectory)) {

        mkdir(
            $uploadDirectory,
            0777,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Nom unique
    |--------------------------------------------------------------------------
    */

    $fileName =
        bin2hex(random_bytes(16))
        . "."
        . $extension;


    $destination =
        $uploadDirectory
        . $fileName;


    /*
    |--------------------------------------------------------------------------
    | Upload
    |--------------------------------------------------------------------------
    */

    if (!move_uploaded_file(
        $file['tmp_name'],
        $destination
    )) {

        errorResponse(
            "Impossible d'enregistrer la photo.",
            500
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Chemin enregistré DB
    |--------------------------------------------------------------------------
    */

    $relativePath =
        "vehicules/"
        . $id_vehicule
        . "/"
        . $fileName;


    /*
    |--------------------------------------------------------------------------
    | INSERT
    |--------------------------------------------------------------------------
    */

    try {

        $sql = "
            INSERT INTO photo_vehicule
            (
                id_vehicule,
                nom_fichier,
                chemin
            )
            VALUES
            (
                ?,
                ?,
                ?
            )
        ";


        $stmt = $db->prepare($sql);

        $stmt->execute([
            $id_vehicule,
            $fileName,
            $relativePath
        ]);


        $id_photo =
            $db->lastInsertId();


        successResponse(
            "Photo ajoutée avec succès.",
            [
                "id_photo_vehicule" => $id_photo,
                "id_vehicule" => $id_vehicule,
                "nom_fichier" => $fileName,
                "chemin" => $relativePath
            ]
        );


    } catch (PDOException $e) {

        /*
        |--------------------------------------------------------------------------
        | Supprimer fichier si INSERT échoue
        |--------------------------------------------------------------------------
        */

        if (file_exists($destination)) {

            unlink($destination);
        }


        error_log($e->getMessage());

        errorResponse(
            "Erreur lors de l'enregistrement de la photo.",
            500
        );
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| DELETE
|
| /photo_vehicule/?id_photo_vehicule=1
|--------------------------------------------------------------------------
*/

if ($method === 'DELETE') {

    $id_photo =
        $_GET['id_photo_vehicule'] ?? '';


    if (!is_numeric($id_photo)) {

        errorResponse(
            "ID photo invalide."
        );
    }


    try {

        /*
        |--------------------------------------------------------------------------
        | Récupérer photo
        |--------------------------------------------------------------------------
        */

        $sql = "
            SELECT
                id_photo_vehicule,
                chemin
            FROM photo_vehicule
            WHERE id_photo_vehicule = ?
            LIMIT 1
        ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            $id_photo
        ]);

        $photo =
            $stmt->fetch(PDO::FETCH_ASSOC);


        if (!$photo) {

            errorResponse(
                "Photo introuvable.",
                404
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Supprimer DB
        |--------------------------------------------------------------------------
        */

        $stmt = $db->prepare(
            "DELETE FROM photo_vehicule
             WHERE id_photo_vehicule = ?"
        );

        $stmt->execute([
            $id_photo
        ]);


        /*
        |--------------------------------------------------------------------------
        | Supprimer fichier
        |--------------------------------------------------------------------------
        */

        $filePath =
            __DIR__
            . "/../../uploads/"
            . $photo['chemin'];


        if (file_exists($filePath)) {

            unlink($filePath);
        }


        successResponse(
            "Photo supprimée avec succès.",
            [
                "id_photo_vehicule" => (int)$id_photo
            ]
        );


    } catch (PDOException $e) {

        error_log($e->getMessage());

        errorResponse(
            "Erreur lors de la suppression de la photo.",
            500
        );
    }

    exit;
}


/*
|--------------------------------------------------------------------------
| METHOD NOT ALLOWED
|--------------------------------------------------------------------------
*/

errorResponse(
    "Méthode non autorisée.",
    405
);