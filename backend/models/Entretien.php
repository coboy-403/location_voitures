<?php

class Entretien
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /* =====================================================
       GET ALL
    ===================================================== */

    public function getAll(): array
    {
        $sql = "
            SELECT
                e.id_entretien,
                e.type_entretien,
                e.description,
                e.date_entretien,
                e.cout,
                e.garage,
                e.kilometrage,
                e.statut AS statut_entretien,
                e.id_vehicule,

                v.marque,
                v.modele,
                v.immatriculation,
                v.statut AS statut_vehicule,
                v.photo_url

            FROM entretien e

            INNER JOIN vehicule v
                ON v.id_vehicule = e.id_vehicule

            ORDER BY e.id_entretien DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /* =====================================================
       GET BY ID
    ===================================================== */

    public function getById(int $id): ?array
    {
        $sql = "
            SELECT
                e.id_entretien,
                e.type_entretien,
                e.description,
                e.date_entretien,
                e.cout,
                e.garage,
                e.kilometrage,
                e.statut AS statut_entretien,
                e.id_vehicule,

                v.marque,
                v.modele,
                v.immatriculation,
                v.statut AS statut_vehicule,
                v.photo_url

            FROM entretien e

            INNER JOIN vehicule v
                ON v.id_vehicule = e.id_vehicule

            WHERE e.id_entretien = :id

            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }


    /* =====================================================
       GET BY VEHICULE
    ===================================================== */

    public function getByVehicule(int $idVehicule): array
    {
        $sql = "
            SELECT
                e.id_entretien,
                e.type_entretien,
                e.description,
                e.date_entretien,
                e.cout,
                e.garage,
                e.kilometrage,
                e.statut AS statut_entretien,
                e.id_vehicule,

                v.marque,
                v.modele,
                v.immatriculation,
                v.statut AS statut_vehicule,
                v.photo_url

            FROM entretien e

            INNER JOIN vehicule v
                ON v.id_vehicule = e.id_vehicule

            WHERE e.id_vehicule = :id_vehicule

            ORDER BY
                e.date_entretien DESC,
                e.id_entretien DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id_vehicule' => $idVehicule
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /* =====================================================
       CREATE
    ===================================================== */

    public function create(array $data): int
    {
        $sql = "
            INSERT INTO entretien
            (
                type_entretien,
                description,
                date_entretien,
                cout,
                garage,
                kilometrage,
                statut,
                id_vehicule
            )
            VALUES
            (
                :type_entretien,
                :description,
                :date_entretien,
                :cout,
                :garage,
                :kilometrage,
                :statut,
                :id_vehicule
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':type_entretien' => $data['type_entretien'],

            ':description' =>
                $data['description'] ?? null,

            ':date_entretien' =>
                $data['date_entretien'] ?? null,

            ':cout' =>
                $data['cout'] ?? 0,

            ':garage' =>
                $data['garage'] ?? null,

            ':kilometrage' =>
                $data['kilometrage'] ?? 0,

            ':statut' =>
                $data['statut'] ?? 'planifie',

            ':id_vehicule' =>
                (int)$data['id_vehicule']
        ]);

        return (int)$this->db->lastInsertId();
    }


    /* =====================================================
       UPDATE
    ===================================================== */

    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE entretien

            SET
                type_entretien = :type_entretien,
                description = :description,
                date_entretien = :date_entretien,
                cout = :cout,
                garage = :garage,
                kilometrage = :kilometrage,
                statut = :statut

            WHERE id_entretien = :id
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':type_entretien' =>
                $data['type_entretien'],

            ':description' =>
                $data['description'] ?? null,

            ':date_entretien' =>
                $data['date_entretien'] ?? null,

            ':cout' =>
                $data['cout'] ?? 0,

            ':garage' =>
                $data['garage'] ?? null,

            ':kilometrage' =>
                $data['kilometrage'] ?? 0,

            ':statut' =>
                $data['statut'],

            ':id' =>
                $id
        ]);

        return true;
    }


    /* =====================================================
       FINISH
       
       Entretien:
       termine

       Véhicule:
       disponible
    ===================================================== */

    public function finish(int $id): bool
    {
        $this->db->beginTransaction();

        try {

            $entretien = $this->getById($id);

            if (!$entretien) {
                throw new Exception(
                    'Entretien introuvable.'
                );
            }

            $stmt = $this->db->prepare("
                UPDATE entretien

                SET statut = 'termine'

                WHERE id_entretien = :id
            ");

            $stmt->execute([
                ':id' => $id
            ]);


            $stmt = $this->db->prepare("
                UPDATE vehicule

                SET statut = 'disponible'

                WHERE id_vehicule = :id_vehicule
            ");

            $stmt->execute([
                ':id_vehicule' =>
                    (int)$entretien['id_vehicule']
            ]);


            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }


    /* =====================================================
       DELETE
    ===================================================== */

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM entretien
            WHERE id_entretien = :id
        ");

        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->rowCount() > 0;
    }
}