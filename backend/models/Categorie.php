<?php

class Categorie
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------
    | Liste
    |--------------------------------------------------
    */
    public function getAll()
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Categorie
            ORDER BY id_categorie DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Une catégorie
    |--------------------------------------------------
    */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Categorie
            WHERE id_categorie = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Vérifier nom
    |--------------------------------------------------
    */
    public function nomExists(string $nom, ?int $ignoreId = null): bool
    {
        $sql = "
            SELECT id_categorie
            FROM Categorie
            WHERE nom = :nom
        ";

        if ($ignoreId !== null) {
            $sql .= " AND id_categorie <> :id";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(":nom", $nom);

        if ($ignoreId !== null) {
            $stmt->bindValue(":id", $ignoreId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->fetch() !== false;
    }
        /*
    |--------------------------------------------------
    | Ajouter
    |--------------------------------------------------
    */
    public function create(array $data)
    {
        $sql = "
            INSERT INTO Categorie
            (
                nom,
                description,
                prix_journalier,
                caution
            )
            VALUES
            (
                :nom,
                :description,
                :prix_journalier,
                :caution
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
            UPDATE Categorie
            SET
                nom = :nom,
                description = :description,
                prix_journalier = :prix_journalier,
                caution = :caution
            WHERE id_categorie = :id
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
            DELETE FROM Categorie
            WHERE id_categorie = ?
        ");

        return $stmt->execute([$id]);
    }
}