<?php

/*
|--------------------------------------------------------------------------
| SESSION
|--------------------------------------------------------------------------
*/

session_start();


/*
|--------------------------------------------------------------------------
| HEADERS
|--------------------------------------------------------------------------
*/

header("Content-Type: application/json; charset=UTF-8");


/*
|--------------------------------------------------------------------------
| REQUIRE
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";


/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
*/

try {

    /*
    |--------------------------------------------------------------------------
    | CHECK USER SESSION
    |--------------------------------------------------------------------------
    */

    $idUtilisateur =
        $_SESSION['id_utilisateur']
        ?? $_SESSION['user_id']
        ?? null;


    if (!$idUtilisateur) {

        errorResponse(
            "Utilisateur non connecté.",
            401
        );

        exit;
    }


    $idUtilisateur =
        (int) $idUtilisateur;


    /*
    |--------------------------------------------------------------------------
    | CHECK CLIENT ROLE
    |--------------------------------------------------------------------------
    */

    $role =
        strtoupper(
            $_SESSION['role']
            ?? $_SESSION['type']
            ?? ''
        );


    if ($role !== 'CLIENT') {

        errorResponse(
            "Accès réservé au client.",
            403
        );

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | DATABASE
    |--------------------------------------------------------------------------
    */

    $database =
        new Database();

    $db =
        $database->getConnection();


    /*
    |--------------------------------------------------------------------------
    | GET CLIENT
    |--------------------------------------------------------------------------
    */

    $stmt =
        $db->prepare("
            SELECT
                id_client
            FROM Client
            WHERE id_utilisateur = ?
            LIMIT 1
        ");


    $stmt->execute([
        $idUtilisateur
    ]);


    $client =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (!$client) {

        errorResponse(
            "Profil client introuvable.",
            404
        );

        exit;
    }


    $idClient =
        (int) $client['id_client'];


    /*
    |--------------------------------------------------------------------------
    | GET CLIENT PAYMENTS
    |--------------------------------------------------------------------------
    |
    | Client
    |   ↓
    | Reservation
    |   ↓
    | Location
    |   ↓
    | Paiement
    |
    */

    $sql = "

        SELECT

            /* PAYMENT */
            p.id_paiement,
            p.montant,
            p.date_paiement,
            p.mode_paiement,
            p.type_paiement,
            p.statut,
            p.reference,
            p.id_location,

            /* LOCATION */
            l.id_reservation,
            l.date_depart,
            l.date_retour_prevue,
            l.date_retour_effective,
            l.kilometrage_depart,
            l.kilometrage_retour,
            l.statut AS statut_location,

            /* RESERVATION */
            r.id_vehicule,
            r.date_debut,
            r.date_fin,
            r.montant_estime,
            r.statut AS statut_reservation,

            /* VEHICULE */
            v.marque,
            v.modele,
            v.annee,
            v.immatriculation,
            v.couleur,
            v.photo_url

        FROM Paiement p

        INNER JOIN Location l
            ON l.id_location = p.id_location

        INNER JOIN Reservation r
            ON r.id_reservation = l.id_reservation

        INNER JOIN Vehicule v
            ON v.id_vehicule = r.id_vehicule

        WHERE r.id_client = ?

        ORDER BY
            p.id_paiement DESC
    ";


    $stmt =
        $db->prepare($sql);


    $stmt->execute([
        $idClient
    ]);


    $paiements =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

    successResponse(
        "Paiements du client récupérés avec succès.",
        $paiements
    );


} catch (PDOException $e) {

    errorResponse(
        "Erreur SQL : " .
        $e->getMessage(),
        500
    );


} catch (Throwable $e) {

    errorResponse(
        $e->getMessage(),
        500
    );
}