<?php

require_once __DIR__ . "/../models/Assurance.php";
require_once __DIR__ . "/../helpers/response.php";

class AssuranceController
{
    private Assurance $assurance;

    public function __construct(PDO $db)
    {
        $this->assurance = new Assurance($db);
    }

    /*
    |--------------------------------------------------
    | Liste des assurances
    |--------------------------------------------------
    */
    public function index()
    {
        require_once __DIR__ . "/../middleware/admin.php";
        successResponse(
            "Liste des assurances.",
            $this->assurance->getAll()
        );
    }

    /*
    |--------------------------------------------------
    | Une assurance
    |--------------------------------------------------
    */
    public function show($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $assurance = $this->assurance->getById((int)$id);

        if (!$assurance) {
            errorResponse(
                "Assurance introuvable.",
                404
            );
        }

        successResponse(
            "Assurance trouvée.",
            $assurance
        );
    }

    /*
    |--------------------------------------------------
    | Ajouter
    |--------------------------------------------------
    */
    public function store()
    {
        require_once __DIR__ . "/../middleware/admin.php";
        if (
            empty($_POST["compagnie"]) ||
            empty($_POST["num_police"]) ||
            empty($_POST["type"]) ||
            empty($_POST["date_deb"]) ||
            empty($_POST["date_fin"]) ||
            !isset($_POST["prime_annuelle"]) ||
            empty($_POST["statut"])
        ) {
            errorResponse(
                "Tous les champs obligatoires sont requis."
            );
        }

        if (
            strtotime($_POST["date_deb"]) >
            strtotime($_POST["date_fin"])
        ) {
            errorResponse(
                "La date de début doit être avant la date de fin."
            );
        }

        if ((float)$_POST["prime_annuelle"] < 0) {
            errorResponse(
                "La prime annuelle est invalide."
            );
        }

        $id = $this->assurance->create([
            "compagnie" => trim($_POST["compagnie"]),
            "num_police" => trim($_POST["num_police"]),
            "type" => trim($_POST["type"]),
            "date_deb" => $_POST["date_deb"],
            "date_fin" => $_POST["date_fin"],
            "prime_annuelle" => $_POST["prime_annuelle"],
            "statut" => trim($_POST["statut"])
        ]);

        successResponse(
            "Assurance ajoutée avec succès.",
            [
                "id_assurance" => $id
            ]
        );
    }

    /*
    |--------------------------------------------------
    | Modifier
    |--------------------------------------------------
    */
    public function update($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse(
                "ID assurance invalide."
            );
        }

        if (!$this->assurance->getById($id)) {
            errorResponse(
                "Assurance introuvable.",
                404
            );
        }

        if (
            empty($_POST["compagnie"]) ||
            empty($_POST["num_police"]) ||
            empty($_POST["type"]) ||
            empty($_POST["date_deb"]) ||
            empty($_POST["date_fin"]) ||
            !isset($_POST["prime_annuelle"]) ||
            empty($_POST["statut"])
        ) {
            errorResponse(
                "Tous les champs obligatoires sont requis."
            );
        }

        if (
            strtotime($_POST["date_deb"]) >
            strtotime($_POST["date_fin"])
        ) {
            errorResponse(
                "La date de début doit être avant la date de fin."
            );
        }

        if ((float)$_POST["prime_annuelle"] < 0) {
            errorResponse(
                "La prime annuelle est invalide."
            );
        }

        $updated = $this->assurance->update(
            $id,
            [
                "compagnie" => trim($_POST["compagnie"]),
                "num_police" => trim($_POST["num_police"]),
                "type" => trim($_POST["type"]),
                "date_deb" => $_POST["date_deb"],
                "date_fin" => $_POST["date_fin"],
                "prime_annuelle" => $_POST["prime_annuelle"],
                "statut" => trim($_POST["statut"])
            ]
        );

        if (!$updated) {
            errorResponse(
                "Impossible de modifier l'assurance.",
                500
            );
        }

        successResponse(
            "Assurance modifiée avec succès.",
            [
                "id_assurance" => $id
            ]
        );
    }

    /*
    |--------------------------------------------------
    | Supprimer
    |--------------------------------------------------
    */
    public function destroy($id)
    {
        require_once __DIR__ . "/../middleware/admin.php";
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse(
                "ID assurance invalide."
            );
        }

        if (!$this->assurance->getById($id)) {
            errorResponse(
                "Assurance introuvable.",
                404
            );
        }

        $deleted = $this->assurance->delete($id);

        if (!$deleted) {
            errorResponse(
                "Impossible de supprimer l'assurance.",
                500
            );
        }

        successResponse(
            "Assurance supprimée avec succès.",
            [
                "id_assurance" => $id
            ]
        );
    }
}