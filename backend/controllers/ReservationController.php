<?php

require_once __DIR__ . "/../models/Location.php";
require_once __DIR__ . "/../models/Reservation.php";
require_once __DIR__ . "/../models/Vehicule.php";
require_once __DIR__ . "/../helpers/response.php";

class ReservationController
{
    private Reservation $reservation;
    private Vehicule $vehicule;
    private Location $location;
    private PDO $db;

public function __construct(PDO $db)
{
    $this->db = $db;
    $this->reservation = new Reservation($db);
    $this->vehicule = new Vehicule($db);
    $this->location = new Location($db);
}

    public function index()
{
    require_once __DIR__ . "/../middleware/admin.php";

    successResponse(
        "Liste des réservations.",
        $this->reservation->getAll()
    );
}
    public function myReservations()
{
    if (!isset($_SESSION['id_utilisateur'])) {
        errorResponse("Utilisateur non connecté.", 401);
    }

    $stmt = $this->db->prepare("
        SELECT id_client
        FROM Client
        WHERE id_utilisateur = ?
        LIMIT 1
    ");

    $stmt->execute([$_SESSION['id_utilisateur']]);

    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$client) {
        errorResponse("Client introuvable.");
    }

    $reservations = $this->reservation->getByClient($client['id_client']);

    successResponse(
        "Mes réservations.",
        $reservations
    );
}
    
public function confirm($id)
{
    require_once __DIR__ . "/../middleware/admin.php";

    if (empty($id)) {
        errorResponse(
            "ID réservation obligatoire.",
            400
        );
        return;
    }

    $id = (int) $id;

    /*
    |--------------------------------------------------------------------------
    | Récupérer la réservation
    |--------------------------------------------------------------------------
    */

    $reservation = $this->reservation->getById($id);

    if (!$reservation) {
        errorResponse(
            "Réservation introuvable.",
            404
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Vérifier le statut
    |--------------------------------------------------------------------------
    */

    $status = strtolower(
        trim($reservation['statut'] ?? '')
    );

    $status = str_replace(
        ' ',
        '_',
        $status
    );

    if ($status !== 'en_attente') {

        errorResponse(
            "Seules les réservations en attente peuvent être confirmées.",
            400
        );

        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Vérifier la disponibilité du véhicule
    |--------------------------------------------------------------------------
    */

    $vehicleId = (int) $reservation['id_vehicule'];


$available = $this->reservation->vehicleAvailable(
    $vehicleId,
    $reservation['date_debut'],
    $reservation['date_fin'],
    $id
);


    if (!$available) {

        errorResponse(
            "Ce véhicule n'est plus disponible pour cette période.",
            400
        );

        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Transaction
    |--------------------------------------------------------------------------
    */

    $this->db->beginTransaction();

    try {

        /*
        |--------------------------------------------------------------------------
        | Confirmer réservation
        |--------------------------------------------------------------------------
        */

        $confirmed = $this->reservation->confirm($id);

        if (!$confirmed) {

            throw new Exception(
                "Impossible de confirmer la réservation."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Vérifier qu'aucune location n'existe déjà
        |--------------------------------------------------------------------------
        */

        $stmt = $this->db->prepare("
            SELECT id_location
            FROM Location
            WHERE id_reservation = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        $existingLocation = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingLocation) {

            throw new Exception(
                "Une location existe déjà pour cette réservation."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Mettre le véhicule en location
        |--------------------------------------------------------------------------
        */

        $changed = $this->vehicule->changeStatus(
            $vehicleId,
            'loue'
        );

        if ($changed === false) {

            throw new Exception(
                "Impossible de mettre le véhicule en location."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Créer la location
        |--------------------------------------------------------------------------
        */

        $idLocation = $this->location->create([

            'date_depart' =>
                $reservation['date_debut'],

            'date_retour_prevue' =>
                $reservation['date_fin'],

            'kilometrage_depart' =>
                0,

            'etat_depart' =>
                'Bon état',

            'montant_final' =>
                $reservation['montant_estime'],

            'statut' =>
                'en_cours',

            'id_reservation' =>
                $id
        ]);

        if (!$idLocation) {

            throw new Exception(
                "Impossible de créer la location."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Commit
        |--------------------------------------------------------------------------
        */

        $this->db->commit();

        successResponse(
            "Réservation confirmée avec succès.",
            [
                "id_reservation" =>
                    $id,

                "ancien_statut" =>
                    "EN_ATTENTE",

                "nouveau_statut" =>
                    "CONFIRMEE",

                "id_location" =>
                    $idLocation,

                "id_vehicule" =>
                    $vehicleId,

                "statut_vehicule" =>
                    "LOUE"
            ]
        );

    } catch (Throwable $e) {

        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        errorResponse(
            $e->getMessage(),
            500
        );
    }
}

public function reject($id)
{
    require_once __DIR__ . "/../middleware/admin.php";

    if (empty($id)) {
        errorResponse("ID réservation obligatoire.");
    }

    if (!$this->reservation->reject($id)) {
        errorResponse("Impossible de refuser.");
    }

    successResponse(
        "Réservation refusée avec succès.",
        [
            "id_reservation" => $id
        ]
    );
}

public function cancel($id)
{
    require_once __DIR__ . "/../middleware/admin.php";

    if (empty($id)) {
        errorResponse(
            "ID réservation obligatoire.",
            400
        );
        return;
    }

    $id = (int) $id;

    /*
    |--------------------------------------------------------------------------
    | Récupérer la réservation
    |--------------------------------------------------------------------------
    */

    $reservation = $this->reservation->getById($id);

    if (!$reservation) {
        errorResponse(
            "Réservation introuvable.",
            404
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Normaliser le statut
    |--------------------------------------------------------------------------
    */

    $status = strtolower(
        trim(
            $reservation['statut'] ?? ''
        )
    );

    $status = str_replace(
        ' ',
        '_',
        $status
    );

    /*
    |--------------------------------------------------------------------------
    | Vérifier statut autorisé
    |--------------------------------------------------------------------------
    */

    if (
        $status !== 'en_attente' &&
        $status !== 'confirmee'
    ) {
        errorResponse(
            "Cette réservation ne peut pas être annulée.",
            400
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Transaction
    |--------------------------------------------------------------------------
    */

    $this->db->beginTransaction();

    try {

        /*
        |--------------------------------------------------------------------------
        | 1. Annuler réservation
        |--------------------------------------------------------------------------
        */

        $cancelled =
            $this->reservation->cancel($id);

        if (!$cancelled) {
            throw new Exception(
                "Impossible d'annuler la réservation."
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 2. Si réservation confirmée
        |    → véhicule disponible
        |--------------------------------------------------------------------------
        */

        if ($status === 'confirmee') {

            $vehicleId =
                (int) $reservation['id_vehicule'];

            if ($status === 'confirmee') {

    $vehicleId = (int)$reservation['id_vehicule'];

    /*
    |--------------------------------------------------
    | Annuler la location active
    |--------------------------------------------------
    */

    $stmt = $this->db->prepare("
        UPDATE Location
        SET statut = 'annulee'
        WHERE id_reservation = ?
        AND statut = 'en_cours'
    ");

    $stmt->execute([$id]);

    /*
    |--------------------------------------------------
    | Vérifier autre réservation active
    |--------------------------------------------------
    */

    $hasOtherActiveReservation =
        $this->reservation->hasActiveReservationForVehicle(
            $vehicleId,
            $id
        );

    /*
    |--------------------------------------------------
    | Disponible seulement s'il n'y a aucune autre
    | réservation active
    |--------------------------------------------------
    */

    if (!$hasOtherActiveReservation) {

        $changed =
            $this->vehicule->changeStatus(
                $vehicleId,
                'disponible'
            );

        if ($changed === false) {

            throw new Exception(
                "Impossible de remettre le véhicule disponible."
            );
        }
    }
};

            if ($changed === false) {
                throw new Exception(
                    "Impossible de remettre le véhicule disponible."
                );
            }


            /*
            |--------------------------------------------------------------------------
            | 3. Annuler la location associée
            |--------------------------------------------------------------------------
            */

            $stmt = $this->db->prepare("
                UPDATE Location
                SET statut = 'annulee'
                WHERE id_reservation = ?
                AND statut = 'en_cours'
            ");

            $stmt->execute([
                $id
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | 4. Annuler les paiements liés
        |--------------------------------------------------------------------------
        |
        | Paiement appartient à Location
        | Location appartient à Reservation
        |
        */

        $stmt = $this->db->prepare("
            UPDATE Paiement p
            INNER JOIN Location l
                ON p.id_location = l.id_location
            SET p.statut = 'annule'
            WHERE l.id_reservation = ?
            AND p.statut IN ('paye', 'en_attente')
        ");

        $stmt->execute([
            $id
        ]);


        /*
        |--------------------------------------------------------------------------
        | 5. Commit
        |--------------------------------------------------------------------------
        */

        $this->db->commit();


        successResponse(
            "Réservation annulée avec succès.",
            [
                "id_reservation" =>
                    $id,

                "ancien_statut" =>
                    strtoupper($status),

                "nouveau_statut" =>
                    "ANNULEE",

                "vehicule_disponible" =>
                    ($status === 'confirmee')
            ]
        );


    } catch (Throwable $e) {

        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        errorResponse(
            $e->getMessage(),
            500
        );
    }
}


    public function store()
{
    if (!isset($_SESSION['id_utilisateur'])) {
        errorResponse("Utilisateur non connecté.", 401);
    }

    /*
    |-------------------------------------------------
    | Lire les données JSON envoyées par le frontend
    |-------------------------------------------------
    */

    $input = json_decode(
        file_get_contents("php://input"),
        true
    );

    /*
    |-------------------------------------------------
    | Si JSON vide, essayer $_POST
    |-------------------------------------------------
    */

    if (!is_array($input)) {
        $input = $_POST;
    }

    /*
    |-------------------------------------------------
    | Vérifier les champs obligatoires
    |-------------------------------------------------
    */

    $required = [
        'id_vehicule',
        'date_debut',
        'date_fin'
    ];

    foreach ($required as $field) {

        if (
            !isset($input[$field]) ||
            $input[$field] === ''
        ) {

            errorResponse(
                "Le champ {$field} est obligatoire.",
                400
            );

        }

    }

    /*
    |-------------------------------------------------
    | Récupération des données
    |-------------------------------------------------
    */

    $idVehicule = (int) $input['id_vehicule'];

    $dateDebut = trim(
        $input['date_debut']
    );

    $dateFin = trim(
        $input['date_fin']
    );

    /*
    |-------------------------------------------------
    | Vérifier ID véhicule
    |-------------------------------------------------
    */

    if ($idVehicule <= 0) {

        errorResponse(
            "ID véhicule invalide.",
            400
        );

    }

    /*
    |-------------------------------------------------
    | Vérifier les dates
    |-------------------------------------------------
    */

    if (
        empty($dateDebut) ||
        empty($dateFin)
    ) {

        errorResponse(
            "Les dates sont obligatoires.",
            400
        );

    }

    if (
        strtotime($dateDebut) === false ||
        strtotime($dateFin) === false
    ) {

        errorResponse(
            "Format de date invalide.",
            400
        );

    }

    if (
        strtotime($dateDebut) >=
        strtotime($dateFin)
    ) {

        errorResponse(
            "La date de fin doit être après la date de début.",
            400
        );

    }

    /*
    |-------------------------------------------------
    | Récupérer le client connecté
    |-------------------------------------------------
    */

    $stmt = $this->db->prepare("
        SELECT id_client
        FROM Client
        WHERE id_utilisateur = ?
        LIMIT 1
    ");

    $stmt->execute([
        $_SESSION['id_utilisateur']
    ]);

    $client = $stmt->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$client) {

        errorResponse(
            "Client introuvable.",
            404
        );

    }

    /*
    |-------------------------------------------------
    | Vérifier disponibilité véhicule
    |-------------------------------------------------
    */

    if (
        !$this->reservation->vehicleAvailable(
            $idVehicule,
            $dateDebut,
            $dateFin
        )
    ) {

        errorResponse(
            "Ce véhicule est déjà réservé pour cette période.",
            400
        );

    }

    /*
    |-------------------------------------------------
    | Récupérer prix journalier
    |-------------------------------------------------
    */

    $prix =
        $this->vehicule->getPrixJournalier(
            $idVehicule
        );

    if (!$prix) {

        errorResponse(
            "Véhicule introuvable.",
            404
        );

    }

    /*
    |-------------------------------------------------
    | Calcul nombre de jours
    |-------------------------------------------------
    */

    $timestampDebut =
        strtotime($dateDebut);

    $timestampFin =
        strtotime($dateFin);

    $jours =
        ($timestampFin - $timestampDebut)
        / 86400;

    $jours =
        (int) $jours;

    if ($jours <= 0) {

        errorResponse(
            "Nombre de jours invalide.",
            400
        );

    }

    /*
    |-------------------------------------------------
    | Calcul montant
    |-------------------------------------------------
    */

    $montant =
        $jours *
        (float) $prix['prix_journalier'];

    /*
    |-------------------------------------------------
    | Notes
    |-------------------------------------------------
    */

    $notes =
        trim(
            $input['notes'] ?? ''
        );

    /*
    |-------------------------------------------------
    | Créer réservation
    |-------------------------------------------------
    */

    $id =
        $this->reservation->create([

            'date_debut' =>
                $dateDebut,

            'date_fin' =>
                $dateFin,

            'montant_estime' =>
                $montant,

            'statut' =>
                'EN_ATTENTE',

            'notes' =>
                $notes,

            'id_client' =>
                $client['id_client'],

            'id_vehicule' =>
                $idVehicule

        ]);

    /*
    |-------------------------------------------------
    | Réponse
    |-------------------------------------------------
    */

    successResponse(
        "Réservation créée avec succès.",
        [

            "id_reservation" =>
                $id,

            "id_vehicule" =>
                $idVehicule,

            "date_debut" =>
                $dateDebut,

            "date_fin" =>
                $dateFin,

            "nombre_jours" =>
                $jours,

            "prix_journalier" =>
                (float) $prix['prix_journalier'],

            "montant_estime" =>
                $montant,

            "statut" =>
                "EN_ATTENTE"

        ]
    );
}
}