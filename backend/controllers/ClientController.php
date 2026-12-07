<?php

require_once __DIR__ . "/../models/Client.php";
require_once __DIR__ . "/../helpers/response.php";

class ClientController
{
    private Client $client;

    public function __construct(PDO $db)
    {
        $this->client = new Client($db);
    }

    /*
    |--------------------------------------------------------------------------
    | Liste des clients - ADMIN
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        successResponse(
            "Liste des clients.",
            $this->client->getAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Un client - ADMIN
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        $client = $this->client->getById((int)$id);

        if (!$client) {
            errorResponse(
                "Client introuvable.",
                404
            );
            return;
        }

        successResponse(
            "Client trouvé.",
            $client
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ajouter un client
    |--------------------------------------------------------------------------
    */

    public function store()
    {
        $numPermis = trim($_POST["num_permis"] ?? "");

        $dateInscription =
            $_POST["date_inscription"] ?? null;

        $dateNaissance =
            $_POST["date_naissance"] ?? null;

        $adresse =
            trim($_POST["adresse"] ?? "");

        $ville =
            trim($_POST["ville"] ?? "");

        $codePostal =
            trim($_POST["code_postal"] ?? "");

        $fidelite =
            isset($_POST["fidelite"])
                ? (int)$_POST["fidelite"]
                : 0;

        $idUtilisateur =
            isset($_POST["id_utilisateur"])
                ? (int)$_POST["id_utilisateur"]
                : 0;

        if ($numPermis === "") {
            errorResponse(
                "Le numéro de permis est obligatoire."
            );
            return;
        }

        if ($idUtilisateur <= 0) {
            errorResponse(
                "L'utilisateur est obligatoire."
            );
            return;
        }

        if (!$this->client->utilisateurExists($idUtilisateur)) {
            errorResponse(
                "Utilisateur introuvable.",
                404
            );
            return;
        }

        if ($this->client->permisExists($numPermis)) {
            errorResponse(
                "Ce numéro de permis existe déjà."
            );
            return;
        }

        $id = $this->client->create([
            "num_permis" =>
                $numPermis,

            "date_inscription" =>
                $dateInscription ?: null,

            "date_naissance" =>
                $dateNaissance ?: null,

            "adresse" =>
                $adresse ?: null,

            "ville" =>
                $ville ?: null,

            "code_postal" =>
                $codePostal ?: null,

            "fidelite" =>
                $fidelite,

            "id_utilisateur" =>
                $idUtilisateur
        ]);

        successResponse(
            "Client ajouté avec succès.",
            [
                "id_client" => $id
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Modifier un client - ADMIN
    |--------------------------------------------------------------------------
    */

    public function update($id)
    {
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse(
                "ID du client obligatoire.",
                400
            );
            return;
        }

        $client =
            $this->client->getById($id);

        if (!$client) {
            errorResponse(
                "Client introuvable.",
                404
            );
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Récupération des données
        |--------------------------------------------------------------------------
        */

        $data = $_POST;

        if (empty($data)) {

            $rawBody =
                file_get_contents("php://input");

            $jsonData =
                json_decode(
                    $rawBody,
                    true
                );

            if (is_array($jsonData)) {
                $data = $jsonData;
            } else {

                parse_str(
                    $rawBody,
                    $parsedData
                );

                if (is_array($parsedData)) {
                    $data = $parsedData;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Fidélité uniquement
        |--------------------------------------------------------------------------
        */

        if (
            isset($data["fidelite"]) &&
            !isset($data["num_permis"]) &&
            !isset($data["id_utilisateur"])
        ) {

            $fidelite =
                (int)$data["fidelite"];

            if ($fidelite < 0) {
                errorResponse(
                    "Les points fidélité ne peuvent pas être négatifs."
                );
                return;
            }

            $this->client->updateFidelite(
                $id,
                $fidelite
            );

            successResponse(
                "Points fidélité modifiés avec succès.",
                [
                    "id_client" =>
                        $id,

                    "fidelite" =>
                        $fidelite
                ]
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Modification complète
        |--------------------------------------------------------------------------
        */

        $numPermis =
            trim(
                $data["num_permis"] ?? ""
            );

        $dateInscription =
            $data["date_inscription"] ?? null;

        $dateNaissance =
            $data["date_naissance"] ?? null;

        $adresse =
            trim(
                $data["adresse"] ?? ""
            );

        $ville =
            trim(
                $data["ville"] ?? ""
            );

        $codePostal =
            trim(
                $data["code_postal"] ?? ""
            );

        $fidelite =
            isset($data["fidelite"])
                ? (int)$data["fidelite"]
                : 0;

        $idUtilisateur =
            isset($data["id_utilisateur"])
                ? (int)$data["id_utilisateur"]
                : 0;

        if ($numPermis === "") {
            errorResponse(
                "Le numéro de permis est obligatoire."
            );
            return;
        }

        if ($idUtilisateur <= 0) {
            errorResponse(
                "L'utilisateur est obligatoire."
            );
            return;
        }

        if (
            !$this->client->utilisateurExists(
                $idUtilisateur
            )
        ) {
            errorResponse(
                "Utilisateur introuvable.",
                404
            );
            return;
        }

        if (
            $this->client->permisExists(
                $numPermis,
                $id
            )
        ) {
            errorResponse(
                "Ce numéro de permis existe déjà."
            );
            return;
        }

        $this->client->update(
            $id,
            [
                "num_permis" =>
                    $numPermis,

                "date_inscription" =>
                    $dateInscription ?: null,

                "date_naissance" =>
                    $dateNaissance ?: null,

                "adresse" =>
                    $adresse ?: null,

                "ville" =>
                    $ville ?: null,

                "code_postal" =>
                    $codePostal ?: null,

                "fidelite" =>
                    $fidelite,

                "id_utilisateur" =>
                    $idUtilisateur
            ]
        );

        successResponse(
            "Client modifié avec succès.",
            [
                "id_client" =>
                    $id
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Supprimer un client - ADMIN
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse(
                "ID du client obligatoire.",
                400
            );
            return;
        }

        $client =
            $this->client->getById($id);

        if (!$client) {
            errorResponse(
                "Client introuvable.",
                404
            );
            return;
        }

        $this->client->delete($id);

        successResponse(
            "Client supprimé avec succès.",
            [
                "id_client" =>
                    $id
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MON PROFIL - CLIENT CONNECTÉ
    |--------------------------------------------------------------------------
    */

    public function myProfile()
    {
        if (
            !isset($_SESSION["logged_in"]) ||
            $_SESSION["logged_in"] !== true
        ) {
            errorResponse(
                "Utilisateur non connecté.",
                401
            );
            return;
        }

        $idUtilisateur =
            (int)($_SESSION["id_utilisateur"] ?? 0);

        if ($idUtilisateur <= 0) {
            errorResponse(
                "Session utilisateur invalide.",
                401
            );
            return;
        }

        $profile =
            $this->client->getByUserId(
                $idUtilisateur
            );

        if (!$profile) {
            errorResponse(
                "Profil client introuvable.",
                404
            );
            return;
        }

        successResponse(
            "Profil récupéré avec succès.",
            $profile
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MODIFIER MON PROFIL - CLIENT CONNECTÉ
    |--------------------------------------------------------------------------
    */

    public function updateMyProfile()
    {
        if (
            !isset($_SESSION["logged_in"]) ||
            $_SESSION["logged_in"] !== true
        ) {
            errorResponse(
                "Utilisateur non connecté.",
                401
            );
            return;
        }

        $idUtilisateur =
            (int)($_SESSION["id_utilisateur"] ?? 0);

        if ($idUtilisateur <= 0) {
            errorResponse(
                "Session utilisateur invalide.",
                401
            );
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Récupérer JSON
        |--------------------------------------------------------------------------
        */

        $rawBody =
            file_get_contents("php://input");

        $data =
            json_decode(
                $rawBody,
                true
            );

        if (!is_array($data)) {
            $data = $_POST;
        }

        /*
        |--------------------------------------------------------------------------
        | Récupérer le client depuis SESSION
        |--------------------------------------------------------------------------
        */

        $client =
            $this->client->getByUserId(
                $idUtilisateur
            );

        if (!$client) {
            errorResponse(
                "Profil client introuvable.",
                404
            );
            return;
        }

        $idClient =
            (int)$client["id_client"];

        /*
        |--------------------------------------------------------------------------
        | Données utilisateur
        |--------------------------------------------------------------------------
        */

        $nom =
            trim(
                $data["nom"] ?? $client["nom"]
            );

        $prenom =
            trim(
                $data["prenom"] ?? $client["prenom"]
            );

        $email =
            trim(
                $data["email"] ?? $client["email"]
            );

        $telephone =
            trim(
                $data["telephone"] ??
                $client["telephone"] ??
                ""
            );

        /*
        |--------------------------------------------------------------------------
        | Données client
        |--------------------------------------------------------------------------
        */

        $numPermis =
            trim(
                $data["num_permis"] ??
                $client["num_permis"] ??
                ""
            );

        $dateNaissance =
            $data["date_naissance"] ??
            $client["date_naissance"] ??
            null;

        $adresse =
            trim(
                $data["adresse"] ??
                $client["adresse"] ??
                ""
            );

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        if ($nom === "") {
            errorResponse(
                "Le nom est obligatoire."
            );
            return;
        }

        if ($prenom === "") {
            errorResponse(
                "Le prénom est obligatoire."
            );
            return;
        }

        if ($email === "") {
            errorResponse(
                "L'email est obligatoire."
            );
            return;
        }

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            errorResponse(
                "Adresse email invalide."
            );
            return;
        }

        if ($numPermis === "") {
            errorResponse(
                "Le numéro de permis est obligatoire."
            );
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Vérifier email
        |--------------------------------------------------------------------------
        */

        if (
            $this->client->emailExistsForOtherUser(
                $email,
                $idUtilisateur
            )
        ) {
            errorResponse(
                "Cette adresse email est déjà utilisée."
            );
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Vérifier permis
        |--------------------------------------------------------------------------
        */

        if (
            $this->client->permisExists(
                $numPermis,
                $idClient
            )
        ) {
            errorResponse(
                "Ce numéro de permis existe déjà."
            );
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Update Utilisateur
        |--------------------------------------------------------------------------
        */

        $this->client->updateUtilisateur(
            $idUtilisateur,
            [
                "nom" =>
                    $nom,

                "prenom" =>
                    $prenom,

                "email" =>
                    $email,

                "telephone" =>
                    $telephone ?: null
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Update Client
        |--------------------------------------------------------------------------
        */

        $this->client->updateMyProfile(
            $idClient,
            [
                "num_permis" =>
                    $numPermis,

                "date_naissance" =>
                    $dateNaissance ?: null,

                "adresse" =>
                    $adresse ?: null
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Session update
        |--------------------------------------------------------------------------
        */

        $_SESSION["nom"] =
            $nom;

        $_SESSION["prenom"] =
            $prenom;

        $_SESSION["email"] =
            $email;

        /*
        |--------------------------------------------------------------------------
        | Return updated profile
        |--------------------------------------------------------------------------
        */

        $updatedProfile =
            $this->client->getByUserId(
                $idUtilisateur
            );

        successResponse(
            "Profil modifié avec succès.",
            $updatedProfile
        );
    }
}