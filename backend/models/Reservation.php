<?php

class Reservation
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------
    | Retourner toutes les réservations
    |--------------------------------------------------
    */
     public function getAll()
{
    $sql = "
        SELECT
            r.*,
            u.nom,
            u.prenom,
            v.marque,
            v.modele
        FROM Reservation r
        INNER JOIN Client c
            ON r.id_client = c.id_client
        INNER JOIN Utilisateur u
            ON c.id_utilisateur = u.id_utilisateur
        INNER JOIN Vehicule v
            ON r.id_vehicule = v.id_vehicule
        ORDER BY r.id_reservation DESC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}



public function confirm(int $id): bool
{
    $stmt = $this->db->prepare("
        UPDATE Reservation
        SET statut = 'CONFIRMEE'
        WHERE id_reservation = ?
    ");

    return $stmt->execute([$id]);
}

public function reject(int $id): bool
{
    $stmt = $this->db->prepare("
        UPDATE Reservation
        SET statut = 'REFUSEE'
        WHERE id_reservation = ?
    ");

    return $stmt->execute([$id]);
}

public function hasActiveReservationForVehicle(
    int $idVehicule,
    int $excludeReservationId
): bool
{
    $sql = "
        SELECT COUNT(*)
        FROM Reservation r

        LEFT JOIN Location l
            ON l.id_reservation = r.id_reservation

        WHERE r.id_vehicule = ?

        AND r.id_reservation != ?

        AND r.statut IN ('EN_ATTENTE', 'CONFIRMEE')

        AND (
            l.id_location IS NULL
            OR l.statut IN ('en_cours')
        )
    ";

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
        $idVehicule,
        $excludeReservationId
    ]);

    return (int)$stmt->fetchColumn() > 0;
}

public function cancel(int $id): bool
{
    $stmt = $this->db->prepare("
        UPDATE Reservation
        SET statut = 'ANNULEE'
        WHERE id_reservation = ?
        AND statut IN ('EN_ATTENTE', 'CONFIRMEE')
    ");

    $stmt->execute([$id]);

    return $stmt->rowCount() > 0;
}
    /*
    |--------------------------------------------------
    | Une réservation
    |--------------------------------------------------
    */
    public function getById(int $id)
    {
        $sql = "
            SELECT
                *
            FROM Reservation
            WHERE id_reservation = ?
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Réservations d'un client
    |--------------------------------------------------
    */
    public function getByClient(int $idClient)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Reservation
            WHERE id_client = ?
            ORDER BY id_reservation DESC
        ");

        $stmt->execute([$idClient]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Vérifier disponibilité
    |--------------------------------------------------
    */

public function vehicleAvailable(
    int $idVehicule,
    string $dateDebut,
    string $dateFin,
    int $excludeReservationId = 0
): bool
{
    $sql = "
        SELECT COUNT(*)
        FROM Reservation r
        LEFT JOIN Location l
            ON l.id_reservation = r.id_reservation

        WHERE r.id_vehicule = ?

        AND r.id_reservation != ?

        AND r.statut IN ('EN_ATTENTE', 'CONFIRMEE')

        AND (
            r.date_debut < ?
            AND r.date_fin > ?
        )

        AND (
            l.id_location IS NULL
            OR l.statut NOT IN ('terminee', 'annulee')
        )
    ";

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
        $idVehicule,
        $excludeReservationId,
        $dateFin,
        $dateDebut
    ]);

    return (int) $stmt->fetchColumn() === 0;
}
 

    /*
    |--------------------------------------------------
    | Création réservation
    |--------------------------------------------------
    */
    public function create(array $data)
    {
        $sql = "
            INSERT INTO Reservation
            (
                date_debut,
                date_fin,
                date_reservation,
                montant_estime,
                statut,
                notes,
                id_client,
                id_vehicule
            )
            VALUES
            (
                :date_debut,
                :date_fin,
                NOW(),
                :montant_estime,
                :statut,
                :notes,
                :id_client,
                :id_vehicule
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute($data);

        return $this->db->lastInsertId();
    }
   
    /*
    |--------------------------------------------------
    | Supprimer
    |--------------------------------------------------
    */
    public function delete(int $id)
    {
        $stmt = $this->db->prepare("
            DELETE FROM Reservation
            WHERE id_reservation = ?
        ");

        return $stmt->execute([$id]);
    }
}