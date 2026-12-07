<?php

class Paiement
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------
    | Ajouter un paiement
    |--------------------------------------------------
    */
    public function create(array $data)
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $sql = "
            INSERT INTO Paiement
            (
                montant,
                date_paiement,
                mode_paiement,
                type_paiement,
                statut,
                reference,
                id_location,
                id_utilisateur
            )
            VALUES
            (
                :montant,
                NOW(),
                :mode_paiement,
                :type_paiement,
                :statut,
                :reference,
                :id_location,
                :id_utilisateur
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        return $this->db->lastInsertId();
    }

    /*
    |--------------------------------------------------
    | Liste des paiements
    |--------------------------------------------------
    */
    public function getAll()
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $sql = "
            SELECT
                p.*,
                u.nom,
                u.prenom
            FROM Paiement p
            INNER JOIN Utilisateur u
                ON p.id_utilisateur = u.id_utilisateur
            ORDER BY p.id_paiement DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Un paiement
    |--------------------------------------------------
    */
    public function getById(int $id)
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $stmt = $this->db->prepare("
            SELECT *
            FROM Paiement
            WHERE id_paiement = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Paiements d'une location
    |--------------------------------------------------
    */
    public function getByLocation(int $idLocation)
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $stmt = $this->db->prepare("
            SELECT *
            FROM Paiement
            WHERE id_location = ?
            ORDER BY id_paiement DESC
        ");

        $stmt->execute([$idLocation]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function update(int $id, array $data): bool
{
    require_once __DIR__ . "/../middleware/admin.php";
    $sql = "
        UPDATE Paiement
        SET
            montant = :montant,
            mode_paiement = :mode_paiement,
            type_paiement = :type_paiement,
            statut = :statut
        WHERE id_paiement = :id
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
        require_once __DIR__ . "/../middleware/admin.php";
        $stmt = $this->db->prepare("
            DELETE FROM Paiement
            WHERE id_paiement = ?
        ");

        return $stmt->execute([$id]);
    }
}