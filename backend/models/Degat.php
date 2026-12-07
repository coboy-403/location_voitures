<?php

class Degat
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------
    | Liste des dégâts
    |--------------------------------------------------
    */
    public function getAll()
    {
        $sql = "
            SELECT
                d.*,
                l.id_location,
                v.marque,
                v.modele,
                u.nom,
                u.prenom
            FROM Degat d
            INNER JOIN Location l
                ON d.id_location = l.id_location
            INNER JOIN Reservation r
                ON l.id_reservation = r.id_reservation
            INNER JOIN Client c
                ON r.id_client = c.id_client
            INNER JOIN Utilisateur u
                ON c.id_utilisateur = u.id_utilisateur
            INNER JOIN Vehicule v
                ON r.id_vehicule = v.id_vehicule
            ORDER BY d.id_degat DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Un dégât
    |--------------------------------------------------
    */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Degat
            WHERE id_degat = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Dégâts d'une location
    |--------------------------------------------------
    */
    public function getByLocation(int $idLocation)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Degat
            WHERE id_location = ?
            ORDER BY id_degat DESC
        ");

        $stmt->execute([$idLocation]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Ajouter
    |--------------------------------------------------
    */
    public function create(array $data)
    {
        $sql = "
            INSERT INTO Degat
            (
                description,
                gravite,
                cout_reparation,
                date_constat,
                responsable,
                statut,
                localisation,
                id_location,
                id_analyse
            )
            VALUES
            (
                :description,
                :gravite,
                :cout_reparation,
                CURDATE(),
                :responsable,
                :statut,
                :localisation,
                :id_location,
                :id_analyse
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        return $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------
    | Modifier
    |--------------------------------------------------
    */
    public function update(int $id, array $data)
    {
        $sql = "
            UPDATE Degat
            SET
                description = :description,
                gravite = :gravite,
                cout_reparation = :cout_reparation,
                responsable = :responsable,
                statut = :statut,
                localisation = :localisation
            WHERE id_degat = :id
        ";

        $stmt = $this->db->prepare($sql);

        $data["id"] = $id;

        return $stmt->execute($data);
    }

    /*
    |--------------------------------------------------
    | Supprimer
    |--------------------------------------------------
    */
    public function delete(int $id)
    {
        $stmt = $this->db->prepare("
            DELETE FROM Degat
            WHERE id_degat = ?
        ");

        return $stmt->execute([$id]);
    }
}