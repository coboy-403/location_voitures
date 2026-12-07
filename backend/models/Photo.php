<?php

class Photo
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
            FROM Photo
            ORDER BY id_photo DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Une photo
    |--------------------------------------------------
    */

    public function getById(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Photo
            WHERE id_photo = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Vérifier Location
    |--------------------------------------------------
    */

    public function locationExists(int $id): bool
    {
        $stmt = $this->db->prepare("
            SELECT id_location
            FROM Location
            WHERE id_location = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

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
            INSERT INTO Photo
            (
                nom_fichier,
                chemin,
                type_photo,
                id_location
            )
            VALUES
            (
                :nom_fichier,
                :chemin,
                :type_photo,
                :id_location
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
            UPDATE Photo
            SET
                nom_fichier = :nom_fichier,
                chemin = :chemin,
                type_photo = :type_photo,
                id_location = :id_location
            WHERE id_photo = :id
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
            DELETE FROM Photo
            WHERE id_photo = ?
        ");

        return $stmt->execute([$id]);
    }

    /*
    |--------------------------------------------------
    | Photos d'une location
    |--------------------------------------------------
    */
    public function getByLocation(int $idLocation)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Photo
            WHERE id_location = ?
            ORDER BY date_photo DESC
        ");

        $stmt->execute([$idLocation]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}