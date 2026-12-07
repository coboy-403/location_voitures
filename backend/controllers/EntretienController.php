<?php

require_once __DIR__ . "/../models/Entretien.php";
require_once __DIR__ . "/../models/Vehicule.php";
require_once __DIR__ . "/../helpers/response.php";

class EntretienController
{
    private Entretien $entretien;
    private Vehicule $vehicule;
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;

        $this->entretien = new Entretien($db);
        $this->vehicule = new Vehicule($db);
    }


    /* =====================================================
       HELPER : INPUT
    ===================================================== */

    private function getInput(): array
    {
        $contentType =
            $_SERVER["CONTENT_TYPE"]
            ?? "";

        /*
         * JSON
         */
        if (
            stripos(
                $contentType,
                "application/json"
            ) !== false
        ) {

            $raw =
                file_get_contents(
                    "php://input"
                );

            $input =
                json_decode(
                    $raw,
                    true
                );

            return is_array($input)
                ? $input
                : [];
        }

        /*
         * FormData / POST
         */
        if (!empty($_POST)) {

            return $_POST;
        }

        /*
         * Fallback JSON
         */
        $raw =
            file_get_contents(
                "php://input"
            );

        $input =
            json_decode(
                $raw,
                true
            );

        return is_array($input)
            ? $input
            : [];
    }


    /* =====================================================
       HELPER : STATUT ENTRETIEN
    ===================================================== */

    private function getEntretienStatus(
        array $entretien
    ): string {

        /*
         * Priorité au champ statut
         */
        if (
            isset(
                $entretien["statut"]
            )
        ) {

            return strtolower(
                trim(
                    (string)$entretien["statut"]
                )
            );
        }

        /*
         * Certains SELECT utilisent
         * statut_entretien
         */
        if (
            isset(
                $entretien["statut_entretien"]
            )
        ) {

            return strtolower(
                trim(
                    (string)$entretien["statut_entretien"]
                )
            );
        }

        /*
         * Aucun statut
         */
        return "";
    }


    /* =====================================================
       HELPER : STATUT VALIDE
    ===================================================== */

    private function validateStatus(
        string $statut
    ): bool {

        return in_array(
            $statut,
            [
                "planifie",
                "en_cours",
                "termine",
                "annule"
            ],
            true
        );
    }


    /* =====================================================
       HELPER : STATUT VEHICULE
    ===================================================== */

    private function getVehicleStatus(
        string $statut
    ): string {

        if (
            $statut === "termine"
            ||
            $statut === "annule"
        ) {

            return "disponible";
        }

        return "maintenance";
    }


    /* =====================================================
       HELPER : UPDATE VEHICULE
    ===================================================== */

    private function updateVehicleStatus(
        int $idVehicule,
        string $statut
    ): void {

        $nouveauStatut =
            $this->getVehicleStatus(
                $statut
            );

        $stmt =
            $this->db->prepare("
                UPDATE vehicule
                SET statut = :statut
                WHERE id_vehicule = :id_vehicule
            ");

        $stmt->execute([
            ":statut" =>
                $nouveauStatut,

            ":id_vehicule" =>
                $idVehicule
        ]);
    }


    /* =====================================================
       GET ALL ENTRETIENS
    ===================================================== */

    public function index()
    {
        require_once __DIR__ . "/../middleware/admin.php";

        try {

            $entretiens =
                $this->entretien->getAll();

            successResponse(
                "Liste des entretiens.",
                $entretiens
            );

        } catch (Throwable $e) {

            errorResponse(
                "Erreur lors de la récupération des entretiens : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       GET ONE ENTRETIEN
    ===================================================== */

    public function show($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";

        $id =
            (int)$id;

        if ($id <= 0) {

            errorResponse(
                "ID entretien invalide.",
                400
            );

            return;
        }

        try {

            $entretien =
                $this->entretien->getById(
                    $id
                );

            if (!$entretien) {

                errorResponse(
                    "Entretien introuvable.",
                    404
                );

                return;
            }

            successResponse(
                "Entretien trouvé.",
                $entretien
            );

        } catch (Throwable $e) {

            errorResponse(
                "Erreur : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       GET ENTRETIENS BY VEHICULE
    ===================================================== */

    public function byVehicule(
        $idVehicule
    ) {
        require_once __DIR__ . "/../middleware/admin.php";

        $idVehicule =
            (int)$idVehicule;

        if ($idVehicule <= 0) {

            errorResponse(
                "ID véhicule invalide.",
                400
            );

            return;
        }

        try {

            $vehicule =
                $this->vehicule->getById(
                    $idVehicule
                );

            if (!$vehicule) {

                errorResponse(
                    "Véhicule introuvable.",
                    404
                );

                return;
            }

            $entretiens =
                $this->entretien
                    ->getByVehicule(
                        $idVehicule
                    );

            successResponse(
                "Entretiens du véhicule.",
                $entretiens
            );

        } catch (Throwable $e) {

            errorResponse(
                "Erreur : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       CREATE ENTRETIEN
    ===================================================== */

    public function store()
    {
        require_once __DIR__ . "/../middleware/admin.php";

        $input =
            $this->getInput();


        /* -------------------------------------------------
           DATA
        ------------------------------------------------- */

        $typeEntretien =
            trim(
                (string)(
                    $input["type_entretien"]
                    ?? ""
                )
            );

        $dateEntretien =
            trim(
                (string)(
                    $input["date_entretien"]
                    ?? ""
                )
            );

        $idVehicule =
            (int)(
                $input["id_vehicule"]
                ?? 0
            );


        /* -------------------------------------------------
           VALIDATION
        ------------------------------------------------- */

        if ($typeEntretien === "") {

            errorResponse(
                "Le type d'entretien est obligatoire.",
                400
            );

            return;
        }


        if ($dateEntretien === "") {

            errorResponse(
                "La date d'entretien est obligatoire.",
                400
            );

            return;
        }


        if ($idVehicule <= 0) {

            errorResponse(
                "Le véhicule est obligatoire.",
                400
            );

            return;
        }


        /* -------------------------------------------------
           VEHICULE
        ------------------------------------------------- */

        $vehicule =
            $this->vehicule->getById(
                $idVehicule
            );

        if (!$vehicule) {

            errorResponse(
                "Véhicule introuvable.",
                404
            );

            return;
        }


        /* -------------------------------------------------
           STATUT
        ------------------------------------------------- */

        $statut =
            strtolower(
                trim(
                    (string)(
                        $input["statut"]
                        ?? "planifie"
                    )
                )
            );


        if (
            !$this->validateStatus(
                $statut
            )
        ) {

            errorResponse(
                "Statut entretien invalide.",
                400
            );

            return;
        }


        /* -------------------------------------------------
           TRANSACTION
        ------------------------------------------------- */

        $this->db->beginTransaction();

        try {

            /* ---------------------------------------------
               CREATE
            --------------------------------------------- */

            $idEntretien =
                $this->entretien->create([
                    "type_entretien" =>
                        $typeEntretien,

                    "description" =>
                        trim(
                            (string)(
                                $input["description"]
                                ?? ""
                            )
                        ),

                    "date_entretien" =>
                        $dateEntretien,

                    "cout" =>
                        (float)(
                            $input["cout"]
                            ?? 0
                        ),

                    "garage" =>
                        trim(
                            (string)(
                                $input["garage"]
                                ?? ""
                            )
                        ),

                    "kilometrage" =>
                        (int)(
                            $input["kilometrage"]
                            ?? 0
                        ),

                    "statut" =>
                        $statut,

                    "id_vehicule" =>
                        $idVehicule
                ]);


            /* ---------------------------------------------
               VEHICULE
            --------------------------------------------- */

            $nouveauStatut =
                $this->getVehicleStatus(
                    $statut
                );


            $this->updateVehicleStatus(
                $idVehicule,
                $statut
            );


            /* ---------------------------------------------
               COMMIT
            --------------------------------------------- */

            $this->db->commit();


            /* ---------------------------------------------
               RESPONSE
            --------------------------------------------- */

            successResponse(
                "Entretien ajouté avec succès.",
                [
                    "id_entretien" =>
                        (int)$idEntretien,

                    "id_vehicule" =>
                        $idVehicule,

                    "statut_entretien" =>
                        $statut,

                    "statut_vehicule" =>
                        $nouveauStatut
                ]
            );

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();
            }

            errorResponse(
                "Erreur lors de l'ajout de l'entretien : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       UPDATE ENTRETIEN
    ===================================================== */

    public function update($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";

        $id =
            (int)$id;


        if ($id <= 0) {

            errorResponse(
                "ID entretien invalide.",
                400
            );

            return;
        }


        /* -------------------------------------------------
           EXISTING
        ------------------------------------------------- */

        $ancienEntretien =
            $this->entretien->getById(
                $id
            );


        if (!$ancienEntretien) {

            errorResponse(
                "Entretien introuvable.",
                404
            );

            return;
        }


        /*
         * IMPORTANT
         *
         * getById() peut retourner :
         *
         * statut
         *
         * OU
         *
         * statut_entretien
         *
         */

        $ancienStatut =
            $this->getEntretienStatus(
                $ancienEntretien
            );


        /* -------------------------------------------------
           INPUT
        ------------------------------------------------- */

        $input =
            $this->getInput();


        /* -------------------------------------------------
           VEHICULE
        ------------------------------------------------- */

        $ancienIdVehicule =
            (int)(
                $ancienEntretien["id_vehicule"]
                ?? 0
            );


        $idVehicule =
            (int)(
                $input["id_vehicule"]
                ??
                $ancienIdVehicule
            );


        if ($idVehicule <= 0) {

            errorResponse(
                "ID véhicule invalide.",
                400
            );

            return;
        }


        $vehicule =
            $this->vehicule->getById(
                $idVehicule
            );


        if (!$vehicule) {

            errorResponse(
                "Véhicule introuvable.",
                404
            );

            return;
        }


        /* -------------------------------------------------
           DATA
        ------------------------------------------------- */

        $typeEntretien =
            trim(
                (string)(
                    $input["type_entretien"]
                    ??
                    $ancienEntretien["type_entretien"]
                    ??
                    ""
                )
            );


        $dateEntretien =
            $input["date_entretien"]
            ??
            $ancienEntretien["date_entretien"]
            ??
            null;


        $description =
            $input["description"]
            ??
            $ancienEntretien["description"]
            ??
            "";


        $cout =
            $input["cout"]
            ??
            $ancienEntretien["cout"]
            ??
            0;


        $garage =
            $input["garage"]
            ??
            $ancienEntretien["garage"]
            ??
            "";


        $kilometrage =
            $input["kilometrage"]
            ??
            $ancienEntretien["kilometrage"]
            ??
            0;


        /*
         * FIX PRINCIPAL
         *
         * On ne fait plus :
         *
         * $ancienEntretien["statut"]
         *
         * directement.
         */

        $statut =
            strtolower(
                trim(
                    (string)(
                        $input["statut"]
                        ??
                        $ancienStatut
                        ??
                        "planifie"
                    )
                )
            );


        /* -------------------------------------------------
           VALIDATION
        ------------------------------------------------- */

        if ($typeEntretien === "") {

            errorResponse(
                "Le type d'entretien est obligatoire.",
                400
            );

            return;
        }


        if (!$dateEntretien) {

            errorResponse(
                "La date d'entretien est obligatoire.",
                400
            );

            return;
        }


        if (
            !$this->validateStatus(
                $statut
            )
        ) {

            errorResponse(
                "Statut entretien invalide.",
                400
            );

            return;
        }


        /* -------------------------------------------------
           TRANSACTION
        ------------------------------------------------- */

        $this->db->beginTransaction();

        try {

            /* ---------------------------------------------
               UPDATE ENTRETIEN
            --------------------------------------------- */

            $updated =
                $this->entretien->update(
                    $id,
                    [
                        "type_entretien" =>
                            $typeEntretien,

                        "description" =>
                            $description,

                        "date_entretien" =>
                            $dateEntretien,

                        "cout" =>
                            (float)$cout,

                        "garage" =>
                            $garage,

                        "kilometrage" =>
                            (int)$kilometrage,

                        "statut" =>
                            $statut,

                        "id_vehicule" =>
                            $idVehicule
                    ]
                );


            if (!$updated) {

                throw new Exception(
                    "Impossible de modifier l'entretien."
                );
            }


            /* ---------------------------------------------
               VEHICULE
            --------------------------------------------- */

            $nouveauStatutVehicule =
                $this->getVehicleStatus(
                    $statut
                );


            /*
             * Si le véhicule a changé :
             *
             * ancien véhicule -> disponible
             * nouveau véhicule -> statut selon entretien
             */

            if (
                $ancienIdVehicule > 0
                &&
                $ancienIdVehicule !== $idVehicule
            ) {

                $stmtAncien =
                    $this->db->prepare("
                        UPDATE vehicule
                        SET statut = 'disponible'
                        WHERE id_vehicule = :id_vehicule
                    ");

                $stmtAncien->execute([
                    ":id_vehicule" =>
                        $ancienIdVehicule
                ]);
            }


            $this->updateVehicleStatus(
                $idVehicule,
                $statut
            );


            /* ---------------------------------------------
               COMMIT
            --------------------------------------------- */

            $this->db->commit();


            /* ---------------------------------------------
               RESPONSE
            --------------------------------------------- */

            successResponse(
                "Entretien modifié avec succès.",
                [
                    "id_entretien" =>
                        $id,

                    "id_vehicule" =>
                        $idVehicule,

                    "ancien_statut" =>
                        $ancienStatut !== ""
                            ? $ancienStatut
                            : null,

                    "nouveau_statut_entretien" =>
                        $statut,

                    "nouveau_statut_vehicule" =>
                        $nouveauStatutVehicule
                ]
            );

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();
            }

            errorResponse(
                "Erreur lors de la modification : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       TERMINER ENTRETIEN
    ===================================================== */

    public function terminer($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";

        $id =
            (int)$id;


        if ($id <= 0) {

            errorResponse(
                "ID entretien invalide.",
                400
            );

            return;
        }


        $entretien =
            $this->entretien->getById(
                $id
            );


        if (!$entretien) {

            errorResponse(
                "Entretien introuvable.",
                404
            );

            return;
        }


        $ancienStatut =
            $this->getEntretienStatus(
                $entretien
            );


        if (
            $ancienStatut === "termine"
        ) {

            errorResponse(
                "Cet entretien est déjà terminé.",
                400
            );

            return;
        }


        $this->db->beginTransaction();

        try {

            $updated =
                $this->entretien->update(
                    $id,
                    [
                        "type_entretien" =>
                            $entretien["type_entretien"]
                            ?? "",

                        "description" =>
                            $entretien["description"]
                            ?? "",

                        "date_entretien" =>
                            $entretien["date_entretien"]
                            ?? null,

                        "cout" =>
                            $entretien["cout"]
                            ?? 0,

                        "garage" =>
                            $entretien["garage"]
                            ?? "",

                        "kilometrage" =>
                            $entretien["kilometrage"]
                            ?? 0,

                        "statut" =>
                            "termine"
                    ]
                );


            if (!$updated) {

                throw new Exception(
                    "Impossible de terminer l'entretien."
                );
            }


            $idVehicule =
                (int)(
                    $entretien["id_vehicule"]
                    ?? 0
                );


            if ($idVehicule <= 0) {

                throw new Exception(
                    "Véhicule associé introuvable."
                );
            }


            $this->updateVehicleStatus(
                $idVehicule,
                "termine"
            );


            $this->db->commit();


            successResponse(
                "Entretien terminé. Le véhicule est maintenant disponible.",
                [
                    "id_entretien" =>
                        $id,

                    "id_vehicule" =>
                        $idVehicule,

                    "statut_entretien" =>
                        "termine",

                    "statut_vehicule" =>
                        "disponible"
                ]
            );

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();
            }

            errorResponse(
                "Erreur lors de la finalisation de l'entretien : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       ANNULER ENTRETIEN
    ===================================================== */

    public function annuler($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";

        $id =
            (int)$id;


        if ($id <= 0) {

            errorResponse(
                "ID entretien invalide.",
                400
            );

            return;
        }


        $entretien =
            $this->entretien->getById(
                $id
            );


        if (!$entretien) {

            errorResponse(
                "Entretien introuvable.",
                404
            );

            return;
        }


        $this->db->beginTransaction();

        try {

            $updated =
                $this->entretien->update(
                    $id,
                    [
                        "type_entretien" =>
                            $entretien["type_entretien"]
                            ?? "",

                        "description" =>
                            $entretien["description"]
                            ?? "",

                        "date_entretien" =>
                            $entretien["date_entretien"]
                            ?? null,

                        "cout" =>
                            $entretien["cout"]
                            ?? 0,

                        "garage" =>
                            $entretien["garage"]
                            ?? "",

                        "kilometrage" =>
                            $entretien["kilometrage"]
                            ?? 0,

                        "statut" =>
                            "annule"
                    ]
                );


            if (!$updated) {

                throw new Exception(
                    "Impossible d'annuler l'entretien."
                );
            }


            $idVehicule =
                (int)(
                    $entretien["id_vehicule"]
                    ?? 0
                );


            if ($idVehicule <= 0) {

                throw new Exception(
                    "Véhicule associé introuvable."
                );
            }


            $this->updateVehicleStatus(
                $idVehicule,
                "annule"
            );


            $this->db->commit();


            successResponse(
                "Entretien annulé. Le véhicule est disponible.",
                [
                    "id_entretien" =>
                        $id,

                    "id_vehicule" =>
                        $idVehicule,

                    "statut_entretien" =>
                        "annule",

                    "statut_vehicule" =>
                        "disponible"
                ]
            );

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();
            }

            errorResponse(
                "Erreur lors de l'annulation : "
                . $e->getMessage(),
                500
            );
        }
    }


    /* =====================================================
       DELETE ENTRETIEN
    ===================================================== */

    public function destroy($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";

        $id =
            (int)$id;


        if ($id <= 0) {

            errorResponse(
                "ID entretien invalide.",
                400
            );

            return;
        }


        $entretien =
            $this->entretien->getById(
                $id
            );


        if (!$entretien) {

            errorResponse(
                "Entretien introuvable.",
                404
            );

            return;
        }


        $ancienStatut =
            $this->getEntretienStatus(
                $entretien
            );


        $idVehicule =
            (int)(
                $entretien["id_vehicule"]
                ?? 0
            );


        $this->db->beginTransaction();

        try {

            $deleted =
                $this->entretien->delete(
                    $id
                );


            if (!$deleted) {

                throw new Exception(
                    "Impossible de supprimer l'entretien."
                );
            }


            /*
             * Si l'entretien supprimé était
             * actif, le véhicule redevient disponible.
             */

            if (
                in_array(
                    $ancienStatut,
                    [
                        "planifie",
                        "en_cours"
                    ],
                    true
                )
            ) {

                if (
                    $idVehicule > 0
                ) {

                    $stmt =
                        $this->db->prepare("
                            UPDATE vehicule
                            SET statut = 'disponible'
                            WHERE id_vehicule = :id_vehicule
                        ");

                    $stmt->execute([
                        ":id_vehicule" =>
                            $idVehicule
                    ]);
                }
            }


            $this->db->commit();


            successResponse(
                "Entretien supprimé avec succès.",
                [
                    "id_entretien" =>
                        $id,

                    "id_vehicule" =>
                        $idVehicule
                ]
            );

        } catch (Throwable $e) {

            if (
                $this->db->inTransaction()
            ) {

                $this->db->rollBack();
            }

            errorResponse(
                "Erreur lors de la suppression : "
                . $e->getMessage(),
                500
            );
        }
    }
}