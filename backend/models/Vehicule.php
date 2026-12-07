<?php

class Vehicule
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * =========================================================
     * GET ALL VEHICLES
     * =========================================================
     */
    public function getAll(): array
    {
        $sql = "
            SELECT
                v.*,
                c.nom AS categorie,
                c.prix_journalier,
                c.caution
            FROM Vehicule v
            INNER JOIN Categorie c
                ON v.id_categorie = c.id_categorie
            ORDER BY v.id_vehicule DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        $vehicules = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($vehicules as &$vehicule) {

            $vehicule['photos'] =
                $this->getPhotos((int)$vehicule['id_vehicule']);
        }

        return $vehicules;
    }


    /**
     * =========================================================
     * GET ONE VEHICLE
     * =========================================================
     */
    public function getById($id)
{
    $sql = "
        SELECT
            v.*,
            c.nom AS categorie,
            c.prix_journalier,
            c.caution
        FROM Vehicule v
        INNER JOIN Categorie c
            ON v.id_categorie = c.id_categorie
        WHERE v.id_vehicule = ?
        LIMIT 1
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$id]);

    $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vehicle) {
        return false;
    }

    $photoStmt = $this->db->prepare("
        SELECT
            id_photo_vehicule,
            id_vehicule,
            nom_fichier,
            chemin
        FROM photo_vehicule
        WHERE id_vehicule = ?
        ORDER BY id_photo_vehicule ASC
    ");

    $photoStmt->execute([$id]);

    $vehicle['photos'] =
        $photoStmt->fetchAll(PDO::FETCH_ASSOC);

    return $vehicle;
}


    /**
     * =========================================================
     * CHECK IMMATRICULATION
     * =========================================================
     */
    public function immatriculationExists(
        string $immatriculation,
        ?int $ignoreId = null
    ): bool {

        $sql = "
            SELECT id_vehicule
            FROM Vehicule
            WHERE immatriculation = :immatriculation
        ";

        if ($ignoreId !== null) {
            $sql .= " AND id_vehicule <> :id";
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(
            ':immatriculation',
            $immatriculation
        );

        if ($ignoreId !== null) {
            $stmt->bindValue(
                ':id',
                $ignoreId,
                PDO::PARAM_INT
            );
        }

        $stmt->execute();

        return $stmt->fetch() !== false;
    }


    /**
     * =========================================================
     * CREATE VEHICLE
     * =========================================================
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO Vehicule
            (
                marque,
                modele,
                annee,
                immatriculation,
                couleur,
                kilometrage,
                carburant,
                boite_vitesse,
                nombre_place,
                statut,
                photo_url,
                id_categorie,
                id_assurance
            )
            VALUES
            (
                :marque,
                :modele,
                :annee,
                :immatriculation,
                :couleur,
                :kilometrage,
                :carburant,
                :boite_vitesse,
                :nombre_place,
                :statut,
                :photo_url,
                :id_categorie,
                :id_assurance
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':marque'          => $data['marque'],
            ':modele'         => $data['modele'],
            ':annee'          => $data['annee'],
            ':immatriculation'=> $data['immatriculation'],
            ':couleur'        => $data['couleur'],
            ':kilometrage'    => $data['kilometrage'],
            ':carburant'      => $data['carburant'],
            ':boite_vitesse'  => $data['boite_vitesse'],
            ':nombre_place'   => $data['nombre_place'],
            ':statut'         => $data['statut'],
            ':photo_url'      => $data['photo_url'],
            ':id_categorie'   => $data['id_categorie'],
            ':id_assurance'   => $data['id_assurance']
        ]);

        return (int)$this->db->lastInsertId();
    }


    /**
     * =========================================================
     * UPDATE VEHICLE
     * =========================================================
     */
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE Vehicule SET

                marque = :marque,
                modele = :modele,
                annee = :annee,
                immatriculation = :immatriculation,
                couleur = :couleur,
                kilometrage = :kilometrage,
                carburant = :carburant,
                boite_vitesse = :boite_vitesse,
                nombre_place = :nombre_place,
                statut = :statut,
                photo_url = :photo_url,
                id_categorie = :id_categorie,
                id_assurance = :id_assurance

            WHERE id_vehicule = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([

            ':marque'          => $data['marque'],
            ':modele'         => $data['modele'],
            ':annee'           => $data['annee'],
            ':immatriculation'=> $data['immatriculation'],
            ':couleur'         => $data['couleur'],
            ':kilometrage'    => $data['kilometrage'],
            ':carburant'      => $data['carburant'],
            ':boite_vitesse'  => $data['boite_vitesse'],
            ':nombre_place'   => $data['nombre_place'],
            ':statut'         => $data['statut'],
            ':photo_url'      => $data['photo_url'],
            ':id_categorie'   => $data['id_categorie'],
            ':id_assurance'   => $data['id_assurance'],
            ':id'             => $id
        ]);
    }


    /**
     * =========================================================
     * DELETE VEHICLE
     * =========================================================
     */
    public function delete($id): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM Vehicule
            WHERE id_vehicule = ?
        ");

        return $stmt->execute([$id]);
    }


    /**
     * =========================================================
     * GET PHOTOS OF VEHICLE
     * =========================================================
     */
    public function getPhotos(int $idVehicule): array
    {
        $stmt = $this->db->prepare("
            SELECT
                id_photo_vehicule,
                id_vehicule,
                nom_fichier,
                chemin,
                date_photo
            FROM photo_vehicule
            WHERE id_vehicule = ?
            ORDER BY id_photo_vehicule ASC
        ");

        $stmt->execute([$idVehicule]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * =========================================================
     * ADD ONE PHOTO
     * =========================================================
     */
    public function addPhoto(
        int $idVehicule,
        string $nomFichier,
        string $chemin
    ): int {

        $stmt = $this->db->prepare("
            INSERT INTO photo_vehicule
            (
                id_vehicule,
                nom_fichier,
                chemin
            )
            VALUES
            (
                ?,
                ?,
                ?
            )
        ");

        $stmt->execute([
            $idVehicule,
            $nomFichier,
            $chemin
        ]);

        return (int)$this->db->lastInsertId();
    }


    /**
     * =========================================================
     * DELETE ALL PHOTOS OF VEHICLE
     * =========================================================
     */
    public function deletePhotos(int $idVehicule): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM photo_vehicule
            WHERE id_vehicule = ?
        ");

        return $stmt->execute([$idVehicule]);
    }


    /**
     * =========================================================
     * GET OLD PHOTO_URL
     * =========================================================
     */
    public function getPhoto(int $id): ?string
    {
        $stmt = $this->db->prepare("
            SELECT photo_url
            FROM Vehicule
            WHERE id_vehicule = ?
            LIMIT 1
        ");

        $stmt->execute([$id]);

        $photo = $stmt->fetchColumn();

        return $photo ?: null;
    }


    /**
     * =========================================================
     * CHANGE STATUS
     * =========================================================
     */
    public function changeStatus(
        int $idVehicule,
        string $statut
    ): bool {

        $stmt = $this->db->prepare("
            UPDATE Vehicule
            SET statut = ?
            WHERE id_vehicule = ?
        ");

        return $stmt->execute([
            $statut,
            $idVehicule
        ]);
    }


    /**
     * =========================================================
     * GET DAILY PRICE
     * =========================================================
     */
    public function getPrixJournalier(int $idVehicule)
    {
        $sql = "
            SELECT
                c.prix_journalier
            FROM Vehicule v
            INNER JOIN Categorie c
                ON v.id_categorie = c.id_categorie
            WHERE v.id_vehicule = ?
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idVehicule]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    /**
     * =========================================================
     * RETURN VEHICLE
     * =========================================================
     */
    public function returnVehicule(
        int $idVehicule,
        int $kilometrage
    ): bool {

        $stmt = $this->db->prepare("
            UPDATE Vehicule
            SET
                kilometrage = ?,
                statut = 'disponible'
            WHERE id_vehicule = ?
        ");

        return $stmt->execute([
            $kilometrage,
            $idVehicule
        ]);
    }
}