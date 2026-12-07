<?php

require_once __DIR__ . "/../models/Degat.php";
require_once __DIR__ . "/../models/Location.php";
require_once __DIR__ . "/../helpers/response.php";

class DegatController
{
    private Degat $degat;
    private Location $location;

    public function __construct(PDO $db)
    {
        $this->degat = new Degat($db);
        $this->location = new Location($db);
    }

    /*
    |--------------------------------------------------
    | Liste
    |--------------------------------------------------
    */
    public function index()
    {
        successResponse(
            "Liste des dégâts.",
            $this->degat->getAll()
        );
    }

    /*
    |--------------------------------------------------
    | Un dégât
    |--------------------------------------------------
    */
    public function show($id)
    {
        $degat = $this->degat->getById((int)$id);

        if (!$degat) {
            errorResponse("Dégât introuvable.", 404);
        }

        successResponse(
            "Dégât trouvé.",
            $degat
        );
    }

    /*
    |--------------------------------------------------
    | Dégâts d'une location
    |--------------------------------------------------
    */
    public function byLocation($idLocation)
    {
        successResponse(
            "Dégâts de la location.",
            $this->degat->getByLocation((int)$idLocation)
        );
    }

    /*
    |--------------------------------------------------
    | Ajouter
    |--------------------------------------------------
    */
    public function store()
    {
        if (
            empty($_POST["description"]) ||
            empty($_POST["gravite"]) ||
            empty($_POST["id_location"])
        ) {
            errorResponse("Tous les champs obligatoires sont requis.");
        }

        $location = $this->location->getById((int)$_POST["id_location"]);

        if (!$location) {
            errorResponse("Location introuvable.");
        }

        $id = $this->degat->create([

            "description" => trim($_POST["description"]),

            "gravite" => trim($_POST["gravite"]),

            "cout_reparation" => $_POST["cout_reparation"] ?? 0,

            "responsable" => $_POST["responsable"] ?? "CLIENT",

            "statut" => "constate",

            "localisation" => $_POST["localisation"] ?? "",

            "id_location" => $_POST["id_location"],

            "id_analyse" => !empty($_POST["id_analyse"])
                ? $_POST["id_analyse"]
                : null

        ]);

        successResponse(
            "Dégât ajouté avec succès.",
            [
                "id_degat" => $id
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
        if (!$this->degat->getById((int)$id)) {
            errorResponse("Dégât introuvable.", 404);
        }

        $this->degat->update((int)$id, [

            "description" => trim($_POST["description"]),

            "gravite" => trim($_POST["gravite"]),

            "cout_reparation" => $_POST["cout_reparation"],

            "responsable" => trim($_POST["responsable"]),

            "statut" => trim($_POST["statut"]),

            "localisation" => trim($_POST["localisation"])

        ]);

        successResponse(
            "Dégât modifié avec succès.",
            [
                "id_degat" => $id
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
        if (!$this->degat->getById((int)$id)) {
            errorResponse("Dégât introuvable.", 404);
        }

        $this->degat->delete((int)$id);

        successResponse(
            "Dégât supprimé avec succès.",
            [
                "id_degat" => $id
            ]
        );
    }
}