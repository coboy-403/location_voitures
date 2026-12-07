<?php

class Client
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------------------------------
    | Liste des clients
    |--------------------------------------------------------------------------
    */

    public function getAll()
    {
        $stmt = $this->db->prepare("
            SELECT
                c.id_client,
                c.num_permis,
                c.date_inscription,
                c.date_naissance,
                c.adresse,
                c.ville,
                c.code_postal,
                c.fidelite,
                c.id_utilisateur,

                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.statut

            FROM Client c

            INNER JOIN Utilisateur u
                ON c.id_utilisateur = u.id_utilisateur

            ORDER BY c.id_client DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Client par ID
    |--------------------------------------------------------------------------
    */

    public function getById(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT
                c.id_client,
                c.num_permis,
                c.date_inscription,
                c.date_naissance,
                c.adresse,
                c.ville,
                c.code_postal,
                c.fidelite,
                c.id_utilisateur,

                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.statut

            FROM Client c

            INNER JOIN Utilisateur u
                ON c.id_utilisateur = u.id_utilisateur

            WHERE c.id_client = ?

            LIMIT 1
        ");

        $stmt->execute([
            $id
        ]);

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Client par ID utilisateur
    |
    | IMPORTANT:
    | Cette méthode permet de récupérer uniquement
    | le profil du client connecté.
    |--------------------------------------------------------------------------
    */

    public function getByUserId(int $idUtilisateur)
    {
        $stmt = $this->db->prepare("
            SELECT
                c.id_client,
                c.num_permis,
                c.date_inscription,
                c.date_naissance,
                c.adresse,
                c.ville,
                c.code_postal,
                c.fidelite,
                c.id_utilisateur,

                u.nom,
                u.prenom,
                u.email,
                u.telephone,
                u.statut

            FROM Client c

            INNER JOIN Utilisateur u
                ON c.id_utilisateur = u.id_utilisateur

            WHERE c.id_utilisateur = ?

            LIMIT 1
        ");

        $stmt->execute([
            $idUtilisateur
        ]);

        return $stmt->fetch(
            PDO::FETCH_ASSOC
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier si utilisateur existe
    |--------------------------------------------------------------------------
    */

    public function utilisateurExists(
        int $idUtilisateur
    ): bool
    {
        $stmt = $this->db->prepare("
            SELECT
                id_utilisateur

            FROM Utilisateur

            WHERE id_utilisateur = ?

            LIMIT 1
        ");

        $stmt->execute([
            $idUtilisateur
        ]);

        return $stmt->fetch() !== false;
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier numéro de permis
    |--------------------------------------------------------------------------
    */

    public function permisExists(
        string $numPermis,
        ?int $excludeId = null
    ): bool
    {
        if ($excludeId === null) {

            $stmt = $this->db->prepare("
                SELECT
                    id_client

                FROM Client

                WHERE num_permis = ?

                LIMIT 1
            ");

            $stmt->execute([
                $numPermis
            ]);

        } else {

            $stmt = $this->db->prepare("
                SELECT
                    id_client

                FROM Client

                WHERE num_permis = ?

                AND id_client != ?

                LIMIT 1
            ");

            $stmt->execute([
                $numPermis,
                $excludeId
            ]);
        }

        return $stmt->fetch() !== false;
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier email pour un autre utilisateur
    |--------------------------------------------------------------------------
    */

    public function emailExistsForOtherUser(
        string $email,
        int $idUtilisateur
    ): bool
    {
        $stmt = $this->db->prepare("
            SELECT
                id_utilisateur

            FROM Utilisateur

            WHERE email = ?

            AND id_utilisateur != ?

            LIMIT 1
        ");

        $stmt->execute([
            $email,
            $idUtilisateur
        ]);

        return $stmt->fetch() !== false;
    }


    /*
    |--------------------------------------------------------------------------
    | Ajouter un client
    |--------------------------------------------------------------------------
    */

    public function create(array $data)
    {
        $sql = "
            INSERT INTO Client
            (
                num_permis,
                date_inscription,
                date_naissance,
                adresse,
                ville,
                code_postal,
                fidelite,
                id_utilisateur
            )

            VALUES
            (
                :num_permis,
                :date_inscription,
                :date_naissance,
                :adresse,
                :ville,
                :code_postal,
                :fidelite,
                :id_utilisateur
            )
        ";

        $stmt = $this->db->prepare(
            $sql
        );

        $stmt->execute(
            $data
        );

        return $this->db->lastInsertId();
    }


    /*
    |--------------------------------------------------------------------------
    | Modifier un client - ADMIN
    |--------------------------------------------------------------------------
    */

    public function update(
        int $id,
        array $data
    )
    {
        $sql = "
            UPDATE Client

            SET
                num_permis = :num_permis,
                date_inscription = :date_inscription,
                date_naissance = :date_naissance,
                adresse = :adresse,
                ville = :ville,
                code_postal = :code_postal,
                fidelite = :fidelite,
                id_utilisateur = :id_utilisateur

            WHERE id_client = :id
        ";

        $stmt = $this->db->prepare(
            $sql
        );

        $data["id"] = $id;

        return $stmt->execute(
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Modifier fidélité
    |--------------------------------------------------------------------------
    */

    public function updateFidelite(
        int $id,
        int $fidelite
    )
    {
        $stmt = $this->db->prepare("
            UPDATE Client

            SET
                fidelite = :fidelite

            WHERE id_client = :id
        ");

        return $stmt->execute([
            "fidelite" =>
                $fidelite,

            "id" =>
                $id
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Modifier les informations utilisateur
    |
    | Utilisé par profil.html
    |--------------------------------------------------------------------------
    */

    public function updateUtilisateur(
        int $idUtilisateur,
        array $data
    ): bool
    {
        $stmt = $this->db->prepare("
            UPDATE Utilisateur

            SET
                nom = :nom,
                prenom = :prenom,
                email = :email,
                telephone = :telephone

            WHERE id_utilisateur = :id
        ");

        return $stmt->execute([
            "nom" =>
                $data["nom"],

            "prenom" =>
                $data["prenom"],

            "email" =>
                $data["email"],

            "telephone" =>
                $data["telephone"],

            "id" =>
                $idUtilisateur
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Modifier le profil Client
    |
    | Utilisé par profil.html
    |--------------------------------------------------------------------------
    */

    public function updateMyProfile(
        int $idClient,
        array $data
    ): bool
    {
        $stmt = $this->db->prepare("
            UPDATE Client

            SET
                num_permis = :num_permis,
                date_naissance = :date_naissance,
                adresse = :adresse

            WHERE id_client = :id
        ");

        return $stmt->execute([
            "num_permis" =>
                $data["num_permis"],

            "date_naissance" =>
                $data["date_naissance"],

            "adresse" =>
                $data["adresse"],

            "id" =>
                $idClient
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Supprimer un client
    |--------------------------------------------------------------------------
    */

    public function delete(
        int $id
    )
    {
        $stmt = $this->db->prepare("
            DELETE FROM Client

            WHERE id_client = ?
        ");

        return $stmt->execute([
            $id
        ]);
    }
}