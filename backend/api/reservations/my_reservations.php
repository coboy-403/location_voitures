<?php

require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../helpers/response.php";

header("Content-Type: application/json; charset=UTF-8");

session_start();

try {

    /*
    |--------------------------------------------------------------------------
    | Vérifier utilisateur connecté
    |--------------------------------------------------------------------------
    */

    $idUtilisateur =
        $_SESSION['id_utilisateur']
        ?? $_SESSION['user_id']
        ?? null;
        error_log("SESSION = " . print_r($_SESSION, true));
    if (!$idUtilisateur) {
        errorResponse(
            "Utilisateur non connecté.",
            401
        );
    }

    $idUtilisateur = (int)$idUtilisateur;


    /*
    |--------------------------------------------------------------------------
    | Vérifier que c'est un CLIENT
    |--------------------------------------------------------------------------
    */

    $role =
        $_SESSION['role']
        ?? $_SESSION['type']
        ?? '';

    if (strtoupper($role) !== 'CLIENT') {
        errorResponse(
            "Accès réservé au client.",
            403
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Connexion DB
    |--------------------------------------------------------------------------
    */

    $database = new Database();
    $db = $database->getConnection();


    /*
    |--------------------------------------------------------------------------
    | Récupérer le client
    |--------------------------------------------------------------------------
    */

    $stmt = $db->prepare("
        SELECT id_client
        FROM Client
        WHERE id_utilisateur = ?
        LIMIT 1
    ");

    $stmt->execute([$idUtilisateur]);

    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$client) {
        errorResponse(
            "Profil client introuvable.",
            404
        );
    }

    $idClient = (int)$client['id_client'];


    /*
    |--------------------------------------------------------------------------
    | Récupérer les réservations
    |--------------------------------------------------------------------------
    */

    $stmt = $db->prepare("
    SELECT
        r.id_reservation,
        r.date_debut,
        r.date_fin,
        r.montant_estime,
        r.statut,

        v.id_vehicule,
        v.marque,
        v.modele,
        v.annee,
        v.immatriculation,
        v.couleur,
        v.photo_url,

        (
            SELECT pv.nom_fichier
            FROM photo_vehicule pv
            WHERE pv.id_vehicule = v.id_vehicule
            ORDER BY pv.id_photo_vehicule ASC
            LIMIT 1
        ) AS photo_principale,

        (
            SELECT pv.chemin
            FROM photo_vehicule pv
            WHERE pv.id_vehicule = v.id_vehicule
            ORDER BY pv.id_photo_vehicule ASC
            LIMIT 1
        ) AS photo_chemin

    FROM Reservation r

    INNER JOIN Vehicule v
        ON r.id_vehicule = v.id_vehicule

    WHERE r.id_client = ?

    ORDER BY r.id_reservation DESC
");

$stmt->execute([$idClient]);

$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    */

    successResponse(
        "Réservations du client récupérées avec succès.",
        $reservations
    );


} catch (PDOException $e) {

    errorResponse(
        "Erreur SQL : " . $e->getMessage(),
        500
    );

} catch (Throwable $e) {

    errorResponse(
        $e->getMessage(),
        500
    );
}