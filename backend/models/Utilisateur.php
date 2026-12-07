<?php

class Utilisateur
{
    private PDO $db;
    
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getDb(): PDO
{
    return $this->db;
}


public function beginTransaction(): bool
{
    return $this->db->beginTransaction();
}


public function commit(): bool
{
    return $this->db->commit();
}


public function rollBack(): bool
{
    return $this->db->rollBack();
}


public function inTransaction(): bool
{
    return $this->db->inTransaction();
}
    /*
    |--------------------------------------------------
    | Liste des utilisateurs
    |--------------------------------------------------
    */
    public function getAll()
    {
        $stmt = $this->db->prepare("
            SELECT
                id_utilisateur,
                nom,
                prenom,
                email,
                role,
                telephone,
                statut,
                date_creation
            FROM Utilisateur
            ORDER BY id_utilisateur DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Un utilisateur
    |--------------------------------------------------
    */
    public function getById(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT
                id_utilisateur,
                nom,
                prenom,
                email,
                role,
                telephone,
                statut,
                date_creation
            FROM Utilisateur
            WHERE id_utilisateur = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /*
    |--------------------------------------------------
    | Vérifier email
    |--------------------------------------------------
    */
    public function emailExists(string $email, ?int $ignoreId = null): bool
    {
        $sql = "
            SELECT id_utilisateur
            FROM Utilisateur
            WHERE email = :email
        ";

        if ($ignoreId !== null) {
            $sql .= " AND id_utilisateur <> :id";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(":email", $email);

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
            INSERT INTO Utilisateur
            (
                nom,
                prenom,
                email,
                password,
                role,
                telephone,
                statut
            )
            VALUES
            (
                :nom,
                :prenom,
                :email,
                :password,
                :role,
                :telephone,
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
        UPDATE Utilisateur
        SET
            nom = :nom,
            prenom = :prenom,
            email = :email,
            telephone = :telephone,
            statut = :statut
        WHERE id_utilisateur = :id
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
            DELETE FROM Utilisateur
            WHERE id_utilisateur = ?
        ");

        return $stmt->execute([$id]);
    }

    /*
    |--------------------------------------------------
    | Login
    |--------------------------------------------------
    */
    public function login(string $email)
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM Utilisateur
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function getByEmail(string $email)
{
    $stmt = $this->db->prepare("
        SELECT
            id_utilisateur,
            nom,
            prenom,
            email,
            password,
            role,
            telephone,
            statut
        FROM Utilisateur
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}
}