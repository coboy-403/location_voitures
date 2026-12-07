<?php

class Location
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }


    /* =====================================================
       GET ALL LOCATIONS
    ===================================================== */

    public function getAll(): array
    {
        $sql = "
            SELECT

                /* LOCATION */
                l.id_location,
                l.id_reservation,
                l.date_depart,
                l.date_retour_prevue,
                l.date_retour_effective,
                l.kilometrage_depart,
                l.kilometrage_retour,
                l.etat_depart,
                l.etat_retour,
                l.montant_final,
                l.statut,

                /* RESERVATION */
                r.id_client,
                r.id_vehicule,
                r.date_debut,
                r.date_fin,
                r.montant_estime,
                r.statut AS statut_reservation,

                /* CLIENT */
                c.id_client AS client_id,

                /* UTILISATEUR */
                u.id_utilisateur,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,

                /* VEHICULE */
                v.id_vehicule AS vehicule_id,
                v.marque,
                v.modele,
                v.annee,
                v.immatriculation,
                v.couleur,
                v.kilometrage,
                v.carburant,
                v.boite_vitesse,
                v.nombre_place,
                v.statut AS statut_vehicule,
                v.photo_url

            FROM location l

            INNER JOIN reservation r
                ON r.id_reservation = l.id_reservation

            INNER JOIN client c
                ON c.id_client = r.id_client

            INNER JOIN utilisateur u
                ON u.id_utilisateur = c.id_utilisateur

            INNER JOIN vehicule v
                ON v.id_vehicule = r.id_vehicule

            ORDER BY
                l.id_location DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /* =====================================================
       GET LOCATION BY ID
    ===================================================== */

    public function getById(int $id): ?array
    {
        $sql = "
            SELECT

                /* LOCATION */
                l.id_location,
                l.id_reservation,
                l.date_depart,
                l.date_retour_prevue,
                l.date_retour_effective,
                l.kilometrage_depart,
                l.kilometrage_retour,
                l.etat_depart,
                l.etat_retour,
                l.montant_final,
                l.statut,

                /* RESERVATION */
                r.id_client,
                r.id_vehicule,
                r.date_debut,
                r.date_fin,
                r.montant_estime,
                r.statut AS statut_reservation,
                r.notes AS reservation_notes,

                /* CLIENT */
                c.id_client AS client_id,
                c.num_permis,
                c.adresse,
                c.ville,
                c.code_postal,
                c.fidelite,

                /* UTILISATEUR */
                u.id_utilisateur,
                u.nom,
                u.prenom,
                u.email,
                u.telephone,

                /* VEHICULE */
                v.id_vehicule AS vehicule_id,
                v.marque,
                v.modele,
                v.annee,
                v.immatriculation,
                v.couleur,
                v.kilometrage,
                v.carburant,
                v.boite_vitesse,
                v.nombre_place,
                v.statut AS statut_vehicule,
                v.photo_url

            FROM location l

            INNER JOIN reservation r
                ON r.id_reservation = l.id_reservation

            INNER JOIN client c
                ON c.id_client = r.id_client

            INNER JOIN utilisateur u
                ON u.id_utilisateur = c.id_utilisateur

            INNER JOIN vehicule v
                ON v.id_vehicule = r.id_vehicule

            WHERE l.id_location = :id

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
   GET LOCATIONS BY CLIENT ID
===================================================== */

public function getByClientId(int $idClient): array
{
    $sql = "
        SELECT

            /* LOCATION */
            l.id_location,
            l.id_reservation,
            l.date_depart,
            l.date_retour_prevue,
            l.date_retour_effective,
            l.kilometrage_depart,
            l.kilometrage_retour,
            l.etat_depart,
            l.etat_retour,
            l.montant_final,
            l.statut,

            /* RESERVATION */
            r.id_client,
            r.id_vehicule,
            r.date_debut,
            r.date_fin,
            r.montant_estime,
            r.statut AS statut_reservation,
            r.notes AS reservation_notes,

            /* VEHICULE */
            v.id_vehicule AS vehicule_id,
            v.marque,
            v.modele,
            v.annee,
            v.immatriculation,
            v.couleur,
            v.kilometrage,
            v.carburant,
            v.boite_vitesse,
            v.nombre_place,
            v.statut AS statut_vehicule,
            v.photo_url

        FROM location l

        INNER JOIN reservation r
            ON r.id_reservation = l.id_reservation

        INNER JOIN vehicule v
            ON v.id_vehicule = r.id_vehicule

        WHERE r.id_client = :id_client

        ORDER BY
            l.id_location DESC
    ";

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
        ':id_client' => $idClient
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    /* =====================================================
       GET VEHICLE ID FROM LOCATION
    ===================================================== */

    public function getVehicleId(int $id): ?int
    {
        $sql = "
            SELECT
                r.id_vehicule

            FROM location l

            INNER JOIN reservation r
                ON r.id_reservation = l.id_reservation

            WHERE l.id_location = :id

            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        $vehicleId = $stmt->fetchColumn();

        return $vehicleId !== false
            ? (int) $vehicleId
            : null;
    }


    /* =====================================================
       RETURN LOCATION
    ===================================================== */

    public function returnLocation(
        int $id,
        ?int $kilometrageRetour = null
    ): bool {

        $sql = "
            UPDATE location

            SET
                statut = 'terminee',
                date_retour_effective = CURDATE(),
                kilometrage_retour = :kilometrage_retour

            WHERE id_location = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':kilometrage_retour' => $kilometrageRetour,
            ':id' => $id
        ]);
    }


    /* =====================================================
       COMPLETE LOCATION + VEHICLE AVAILABLE
    ===================================================== */

    public function completeLocation(
        int $id,
        ?int $kilometrageRetour = null
    ): bool {

        try {

            $this->db->beginTransaction();


            /*
             * Récupérer véhicule
             */
            $vehicleId =
                $this->getVehicleId($id);


            if (!$vehicleId) {

                throw new Exception(
                    "Véhicule introuvable pour cette location."
                );

            }


            /*
             * Terminer location
             */
            $sqlLocation = "
                UPDATE location

                SET
                    statut = 'terminee',
                    date_retour_effective = CURDATE(),
                    kilometrage_retour = :kilometrage_retour

                WHERE id_location = :id
            ";

            $stmt =
                $this->db->prepare(
                    $sqlLocation
                );

            $stmt->execute([
                ':kilometrage_retour' =>
                    $kilometrageRetour,

                ':id' =>
                    $id
            ]);


            /*
             * Véhicule disponible
             */
            $sqlVehicle = "
                UPDATE vehicule

                SET statut = 'disponible'

                WHERE id_vehicule = :id
            ";

            $stmt =
                $this->db->prepare(
                    $sqlVehicle
                );

            $stmt->execute([
                ':id' => $vehicleId
            ]);


            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();

            }

            throw $e;
        }
    }


    /* =====================================================
       SEND VEHICLE TO MAINTENANCE
    ===================================================== */

    public function sendToMaintenance(
        int $id
    ): bool {

        try {

            $this->db->beginTransaction();


            /*
             * Récupérer véhicule
             */
            $vehicleId =
                $this->getVehicleId($id);


            if (!$vehicleId) {

                throw new Exception(
                    "Véhicule introuvable pour cette location."
                );

            }


            /*
             * Terminer location
             *
             * IMPORTANT:
             * location.statut accepte uniquement:
             *
             * en_cours
             * terminee
             * annulee
             *
             * Donc on NE met PAS "Entretien"
             * dans location.
             */
            $sqlLocation = "
                UPDATE location

                SET
                    statut = 'terminee',
                    date_retour_effective = CURDATE()

                WHERE id_location = :id
            ";

            $stmt =
                $this->db->prepare(
                    $sqlLocation
                );

            $stmt->execute([
                ':id' => $id
            ]);


            /*
             * Véhicule -> maintenance
             */
            $sqlVehicle = "
                UPDATE vehicule

                SET statut = 'maintenance'

                WHERE id_vehicule = :id
            ";

            $stmt =
                $this->db->prepare(
                    $sqlVehicle
                );

            $stmt->execute([
                ':id' => $vehicleId
            ]);


            $this->db->commit();

            return true;

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();

            }

            throw $e;
        }
    }

    /* =====================================================
   CREATE LOCATION FROM RESERVATION
===================================================== */

public function create(array $data): int
{
    $sql = "
        INSERT INTO location (
            id_reservation,
            date_depart,
            date_retour_prevue,
            kilometrage_depart,
            etat_depart,
            statut
        )
        VALUES (
            :id_reservation,
            :date_depart,
            :date_retour_prevue,
            :kilometrage_depart,
            :etat_depart,
            :statut
        )
    ";

    $stmt = $this->db->prepare($sql);

    $stmt->execute([
        ':id_reservation'     => $data['id_reservation'],
        ':date_depart'        => $data['date_depart'],
        ':date_retour_prevue' => $data['date_retour_prevue'],
        ':kilometrage_depart' => $data['kilometrage_depart'] ?? null,
        ':etat_depart'        => $data['etat_depart'] ?? null,
        ':statut'             => $data['statut'] ?? 'en_cours'
    ]);

    return (int) $this->db->lastInsertId();
}


    /* =====================================================
       UPDATE STATUS
    ===================================================== */

    public function updateStatus(
        int $id,
        string $status
    ): bool {

        $allowed = [
            'en_cours',
            'terminee',
            'annulee'
        ];

        if (
            !in_array(
                $status,
                $allowed,
                true
            )
        ) {

            throw new InvalidArgumentException(
                "Statut de location invalide."
            );
        }


        $sql = "
            UPDATE location

            SET statut = :statut

            WHERE id_location = :id
        ";

        $stmt =
            $this->db->prepare(
                $sql
            );

        return $stmt->execute([
            ':statut' => $status,
            ':id' => $id
        ]);
    }
}