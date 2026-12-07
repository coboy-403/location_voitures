<?php

require_once __DIR__ . "/../models/Paiement.php";
require_once __DIR__ . "/../models/Location.php";
require_once __DIR__ . "/../helpers/response.php";

class PaiementController
{
    private Paiement $paiement;
    private Location $location;

    public function __construct(PDO $db)
    {
        $this->paiement = new Paiement($db);
        $this->location = new Location($db);
    }

    /*
    |--------------------------------------------------
    | Liste des paiements
    |--------------------------------------------------
    */
    public function index()
    {
        successResponse(
            "Liste des paiements.",
            $this->paiement->getAll()
        );
    }

    /*
    |--------------------------------------------------
    | Un paiement
    |--------------------------------------------------
    */
    public function show($id)
    {
        $paiement = $this->paiement->getById((int)$id);

        if (!$paiement) {
            errorResponse("Paiement introuvable.", 404);
        }

        successResponse(
            "Paiement trouvé.",
            $paiement
        );
    }

    /*
    |--------------------------------------------------
    | Ajouter un paiement
    |--------------------------------------------------
    */
    public function store()
    {
        if (
            empty($_POST['montant']) ||
            empty($_POST['mode_paiement']) ||
            empty($_POST['type_paiement']) ||
            empty($_POST['id_location'])
        ) {
            errorResponse("Tous les champs sont obligatoires.");
        }

        $location = $this->location->getById((int)$_POST['id_location']);

        if (!$location) {
            errorResponse("Location introuvable.");
        }

        $reference = "PAY-" . date("Y") . "-" . strtoupper(substr(md5(uniqid()), 0, 8));

        $id = $this->paiement->create([

            "montant" => $_POST["montant"],

            "mode_paiement" => $_POST["mode_paiement"],

            "type_paiement" => $_POST["type_paiement"],

            "statut" => "paye",

            "reference" => $reference,

            "id_location" => $_POST["id_location"],

            "id_utilisateur" => $_SESSION["id_utilisateur"]

        ]);

        successResponse(
            "Paiement ajouté avec succès.",
            [
                "id_paiement" => $id,
                "reference" => $reference
            ]
        );
    }
    public function update($id)
{
    $paiement = $this->paiement->getById((int)$id);

    if (!$paiement) {
        errorResponse("Paiement introuvable.", 404);
    }

    if (
        empty($_POST["montant"]) ||
        empty($_POST["mode_paiement"]) ||
        empty($_POST["type_paiement"]) ||
        empty($_POST["statut"])
    ) {
        errorResponse("Tous les champs sont obligatoires.");
    }

    $this->paiement->update((int)$id, [

        "montant" => $_POST["montant"],

        "mode_paiement" => trim($_POST["mode_paiement"]),

        "type_paiement" => trim($_POST["type_paiement"]),

        "statut" => trim($_POST["statut"])

    ]);

    successResponse(
        "Paiement modifié avec succès.",
        [
            "id_paiement" => $id
        ]
    );
}
    public function byLocation($idLocation)
{
    successResponse(
        "Paiements de la location.",
        $this->paiement->getByLocation((int)$idLocation)
    );
}
    /*
    |--------------------------------------------------
    | Supprimer
    |--------------------------------------------------
    */
    public function destroy($id)
    {
        if (!$this->paiement->getById((int)$id)) {
            errorResponse("Paiement introuvable.", 404);
        }

        $this->paiement->delete((int)$id);

        successResponse(
            "Paiement supprimé.",
            [
                "id_paiement" => $id
            ]
        );
    }
}