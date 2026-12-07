<?php

class Assurance
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------
    | Liste des assurances
    |--------------------------------------------------
    */
    public function getAll()
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Assurance
            ORDER BY id_assurance DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Une assurance
    |--------------------------------------------------
    */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Assurance
            WHERE id_assurance = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Ajouter
    |--------------------------------------------------
    */
    public function create(array $data)
    {
        $sql = "
            INSERT INTO Assurance
            (
                compagnie,
                num_police,
                type,
                date_deb,
                date_fin,
                prime_annuelle,
                statut
            )
            VALUES
            (
                :compagnie,
                :num_police,
                :type,
                :date_deb,
                :date_fin,
                :prime_annuelle,
                :statut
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
            UPDATE Assurance
            SET
                compagnie = :compagnie,
                num_police = :num_police,
                type = :type,
                date_deb = :date_deb,
                date_fin = :date_fin,
                prime_annuelle = :prime_annuelle,
                statut = :statut
            WHERE id_assurance = :id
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
            DELETE FROM Assurance
            WHERE id_assurance = ?
        ");

        return $stmt->execute([$id]);
    }
}