<?php

class AnalyseIA
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
    |--------------------------------------------------------------------------
    | Liste des analyses
    |--------------------------------------------------------------------------
    */

    public function getAll(): array
    {
        $stmt = $this->db->prepare("
            SELECT
                a.*,

                p1.nom_fichier AS photo_depart,
                p1.chemin AS chemin_photo_depart,

                p2.nom_fichier AS photo_retour,
                p2.chemin AS chemin_photo_retour

            FROM AnalyseIA a

            INNER JOIN Photo p1
                ON a.id_photo_depart = p1.id_photo

            LEFT JOIN Photo p2
                ON a.id_photo_retour = p2.id_photo

            ORDER BY a.id_analyse DESC
        ");

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /*
    |--------------------------------------------------------------------------
    | Une analyse
    |--------------------------------------------------------------------------
    */

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                a.*,

                p1.nom_fichier AS photo_depart,
                p1.chemin AS chemin_photo_depart,

                p2.nom_fichier AS photo_retour,
                p2.chemin AS chemin_photo_retour

            FROM AnalyseIA a

            INNER JOIN Photo p1
                ON a.id_photo_depart = p1.id_photo

            LEFT JOIN Photo p2
                ON a.id_photo_retour = p2.id_photo

            WHERE a.id_analyse = ?

            LIMIT 1
        ");

        $stmt->execute([$id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }


    /*
    |--------------------------------------------------------------------------
    | Récupérer une photo
    |--------------------------------------------------------------------------
    */

    public function getPhotoById(int $idPhoto): ?array
    {
        if ($idPhoto <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT
                id_photo,
                nom_fichier,
                chemin,
                type_photo,
                id_location
            FROM Photo
            WHERE id_photo = ?
            LIMIT 1
        ");

        $stmt->execute([$idPhoto]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier photo départ
    |--------------------------------------------------------------------------
    */

    public function photoDepartExists(int $idPhoto): bool
    {
        if ($idPhoto <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT id_photo
            FROM Photo
            WHERE id_photo = ?
            LIMIT 1
        ");

        $stmt->execute([$idPhoto]);

        return $stmt->fetch() !== false;
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier photo retour
    |--------------------------------------------------------------------------
    */

    public function photoRetourExists(?int $idPhoto): bool
    {
        if ($idPhoto === null) {
            return true;
        }

        if ($idPhoto <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT id_photo
            FROM Photo
            WHERE id_photo = ?
            LIMIT 1
        ");

        $stmt->execute([$idPhoto]);

        return $stmt->fetch() !== false;
    }


    /*
    |--------------------------------------------------------------------------
    | Créer une analyse
    |--------------------------------------------------------------------------
    */

    public function create(array $data): string
    {
        $sql = "
            INSERT INTO AnalyseIA
            (
                score_difference,
                anomalies_detectees,
                rapport,
                statut_analyse,
                version_modele,
                id_photo_depart,
                id_photo_retour
            )
            VALUES
            (
                :score_difference,
                :anomalies_detectees,
                :rapport,
                :statut_analyse,
                :version_modele,
                :id_photo_depart,
                :id_photo_retour
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ":score_difference" =>
                $data["score_difference"] ?? null,

            ":anomalies_detectees" =>
                $data["anomalies_detectees"] ?? null,

            ":rapport" =>
                $data["rapport"] ?? null,

            ":statut_analyse" =>
                $data["statut_analyse"] ?? "en_attente",

            ":version_modele" =>
                $data["version_modele"] ?? null,

            ":id_photo_depart" =>
                $data["id_photo_depart"],

            ":id_photo_retour" =>
                $data["id_photo_retour"] ?? null
        ]);

        return (string) $this->db->lastInsertId();
    }


    /*
    |--------------------------------------------------------------------------
    | Modifier une analyse
    |--------------------------------------------------------------------------
    */

    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
            UPDATE AnalyseIA
            SET
                score_difference = :score_difference,
                anomalies_detectees = :anomalies_detectees,
                rapport = :rapport,
                statut_analyse = :statut_analyse,
                version_modele = :version_modele,
                id_photo_depart = :id_photo_depart,
                id_photo_retour = :id_photo_retour

            WHERE id_analyse = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ":score_difference" =>
                $data["score_difference"] ?? null,

            ":anomalies_detectees" =>
                $data["anomalies_detectees"] ?? null,

            ":rapport" =>
                $data["rapport"] ?? null,

            ":statut_analyse" =>
                $data["statut_analyse"] ?? "en_attente",

            ":version_modele" =>
                $data["version_modele"] ?? null,

            ":id_photo_depart" =>
                $data["id_photo_depart"],

            ":id_photo_retour" =>
                $data["id_photo_retour"] ?? null,

            ":id" => $id
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Supprimer une analyse
    |--------------------------------------------------------------------------
    */

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            DELETE FROM AnalyseIA
            WHERE id_analyse = ?
        ");

        return $stmt->execute([$id]);
    }
}