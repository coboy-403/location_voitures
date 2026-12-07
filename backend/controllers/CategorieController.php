<?php

require_once __DIR__ . "/../models/Categorie.php";
require_once __DIR__ . "/../helpers/response.php";

class CategorieController
{
    private Categorie $categorie;

    public function __construct(PDO $db)
    {
        $this->categorie = new Categorie($db);
    }

    /*
    |--------------------------------------------------
    | Liste
    |--------------------------------------------------
    */
    public function index()
    {
        successResponse(
            "Liste des catégories.",
            $this->categorie->getAll()
        );
    }

    /*
    |--------------------------------------------------
    | Une catégorie
    |--------------------------------------------------
    */
    public function show($id)
    {
        $categorie = $this->categorie->getById((int)$id);

        if (!$categorie) {
            errorResponse("Catégorie introuvable.", 404);
        }

        successResponse(
            "Catégorie trouvée.",
            $categorie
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
            empty($_POST["nom"]) ||
            empty($_POST["prix_journalier"]) ||
            empty($_POST["caution"])
        ) {
            errorResponse("Tous les champs obligatoires sont requis.");
        }

        if ($this->categorie->nomExists($_POST["nom"])) {
            errorResponse("Cette catégorie existe déjà.");
        }

        $id = $this->categorie->create([

            "nom" => trim($_POST["nom"]),

            "description" => $_POST["description"] ?? "",

            "prix_journalier" => $_POST["prix_journalier"],

            "caution" => $_POST["caution"]

        ]);

        successResponse(
            "Catégorie ajoutée avec succès.",
            [
                "id_categorie" => $id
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
        if (!$this->categorie->getById((int)$id)) {
            errorResponse("Catégorie introuvable.", 404);
        }

        if (
            empty($_POST["nom"]) ||
            empty($_POST["prix_journalier"]) ||
            empty($_POST["caution"])
        ) {
            errorResponse("Tous les champs obligatoires sont requis.");
        }

        if ($this->categorie->nomExists($_POST["nom"], (int)$id)) {
            errorResponse("Cette catégorie existe déjà.");
        }

        $this->categorie->update((int)$id, [

            "nom" => trim($_POST["nom"]),

            "description" => $_POST["description"] ?? "",

            "prix_journalier" => $_POST["prix_journalier"],

            "caution" => $_POST["caution"]

        ]);

        successResponse(
            "Catégorie modifiée avec succès.",
            [
                "id_categorie" => $id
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
        if (!$this->categorie->getById((int)$id)) {
            errorResponse("Catégorie introuvable.", 404);
        }

        $this->categorie->delete((int)$id);

        successResponse(
            "Catégorie supprimée avec succès.",
            [
                "id_categorie" => $id
            ]
        );
    }
}