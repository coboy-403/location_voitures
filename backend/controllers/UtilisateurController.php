<?php

require_once __DIR__ . "/../models/Utilisateur.php";
require_once __DIR__ . "/../helpers/response.php";

class UtilisateurController
{
    private Utilisateur $utilisateur;

    public function __construct(PDO $db)
    {
        $this->utilisateur = new Utilisateur($db);
    }

    /*
    |--------------------------------------------------------------------------
    | Liste des utilisateurs
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        successResponse(
            "Liste des utilisateurs.",
            $this->utilisateur->getAll()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Un utilisateur
    |--------------------------------------------------------------------------
    */

    public function show($id)
    {
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse("ID utilisateur invalide.");
        }

        $user = $this->utilisateur->getById($id);

        if (!$user) {
            errorResponse(
                "Utilisateur introuvable.",
                404
            );
        }

        successResponse(
            "Utilisateur trouvé.",
            $user
        );
    }
    /*
|--------------------------------------------------------------------------
| Connexion utilisateur
|--------------------------------------------------------------------------
*/

public function login()
{
    /*
    |--------------------------------------------------------------------------
    | Récupérer les données
    |--------------------------------------------------------------------------
    */

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    if ($email === "") {
        errorResponse(
            "L'email est obligatoire."
        );
        return;
    }

    if ($password === "") {
        errorResponse(
            "Le mot de passe est obligatoire."
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Chercher utilisateur
    |--------------------------------------------------------------------------
    */

    $user = $this->utilisateur->getByEmail($email);

    if (!$user) {
        errorResponse(
            "Email ou mot de passe incorrect.",
            401
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Vérifier mot de passe
    |--------------------------------------------------------------------------
    */

    if (
        !password_verify(
            $password,
            $user["password"]
        )
    ) {
        errorResponse(
            "Email ou mot de passe incorrect.",
            401
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Vérifier statut
    |--------------------------------------------------------------------------
    */

    $statut = strtolower(
        trim($user["statut"] ?? "")
    );

    if (
        $statut !== "" &&
        !in_array(
            $statut,
            ["actif", "active"],
            true
        )
    ) {
        errorResponse(
            "Ce compte est désactivé.",
            403
        );
        return;
    }

    /*
    |--------------------------------------------------------------------------
    | Session
    |--------------------------------------------------------------------------
    */

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION["logged_in"] = true;

    $_SESSION["id_utilisateur"] =
        (int)$user["id_utilisateur"];

    $_SESSION["nom"] =
        $user["nom"];

    $_SESSION["prenom"] =
        $user["prenom"];

    $_SESSION["email"] =
        $user["email"];

    $_SESSION["role"] =
        strtolower(
            trim($user["role"] ?? "")
        );

    /*
    |--------------------------------------------------------------------------
    | Réponse
    |--------------------------------------------------------------------------
    */

    successResponse(
        "Connexion réussie.",
        [
            "id_utilisateur" =>
                (int)$user["id_utilisateur"],

            "nom" =>
                $user["nom"],

            "prenom" =>
                $user["prenom"],

            "email" =>
                $user["email"],

            "telephone" =>
                $user["telephone"] ?? null,

            "role" =>
                strtolower(
                    trim($user["role"] ?? "")
                ),

            "statut" =>
                $user["statut"] ?? null
        ]
    );
}
    /*
    |--------------------------------------------------------------------------
    | Ajouter utilisateur
    |--------------------------------------------------------------------------
    */

    public function store()
{
    $required = [
        "nom",
        "prenom",
        "email",
        "password",
        "role"
    ];

    foreach ($required as $field) {

        if (
            !isset($_POST[$field]) ||
            trim($_POST[$field]) === ""
        ) {
            errorResponse(
                "Le champ {$field} est obligatoire."
            );
        }
    }


    $nom =
        trim($_POST["nom"]);

    $prenom =
        trim($_POST["prenom"]);

    $email =
        trim($_POST["email"]);

    $password =
        $_POST["password"];

    $role =
        strtolower(
            trim($_POST["role"])
        );

    $telephone =
        trim($_POST["telephone"] ?? "");

    $statut =
        trim($_POST["statut"] ?? "actif");


    /*
    |--------------------------------------------------------------------------
    | Vérifier email
    |--------------------------------------------------------------------------
    */

    if (
        $this->utilisateur->emailExists($email)
    ) {

        errorResponse(
            "Cet email existe déjà."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Vérifier role
    |--------------------------------------------------------------------------
    */

    $rolesAutorises = [
        "admin",
        "client"
    ];

    if (
        !in_array(
            $role,
            $rolesAutorises,
            true
        )
    ) {

        errorResponse(
            "Role invalide. Utilisez admin ou client."
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Password
    |--------------------------------------------------------------------------
    */

    $passwordHash =
        password_hash(
            $password,
            PASSWORD_DEFAULT
        );


    /*
    |--------------------------------------------------------------------------
    | Transaction
    |--------------------------------------------------------------------------
    */

    try {

        /*
        | IMPORTANT:
        | $this->utilisateur contient le modèle
        | et le modèle contient la connexion PDO.
        */

        $this->utilisateur->beginTransaction();


        /*
        |--------------------------------------------------------------------------
        | Créer utilisateur
        |--------------------------------------------------------------------------
        */

        $idUtilisateur =
            $this->utilisateur->create([
                "nom" =>
                    $nom,

                "prenom" =>
                    $prenom,

                "email" =>
                    $email,

                "password" =>
                    $passwordHash,

                "role" =>
                    $role,

                "telephone" =>
                    $telephone,

                "statut" =>
                    $statut
            ]);

            if ($role === "client") {

    $stmt = $this->utilisateur->getDb()->prepare("
        INSERT INTO Client
        (
            num_permis,
            date_inscription,
            fidelite,
            id_utilisateur
        )
        VALUES
        (
            ?,
            CURDATE(),
            0,
            ?
        )
    ");

    $numPermis =
        "TEMP-" . $idUtilisateur;

    $stmt->execute([
        $numPermis,
        $idUtilisateur
    ]);
}
        /*
        |--------------------------------------------------------------------------
        | Si CLIENT
        |--------------------------------------------------------------------------
        */

        if ($role === "client") {

            $stmt =
                $this->utilisateur->getDb()->prepare("
                    INSERT INTO Client
                    (
                        date_inscription,
                        fidelite,
                        id_utilisateur
                    )
                    VALUES
                    (
                        CURDATE(),
                        0,
                        ?
                    )
                ");

            $stmt->execute([
                $idUtilisateur
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Commit
        |--------------------------------------------------------------------------
        */

        $this->utilisateur->commit();


        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        successResponse(
            "Utilisateur ajouté avec succès.",
            [
                "id_utilisateur" =>
                    $idUtilisateur,

                "role" =>
                    strtoupper($role)
            ]
        );


    } catch (Throwable $e) {

        /*
        |--------------------------------------------------------------------------
        | Rollback
        |--------------------------------------------------------------------------
        */

        if (
            $this->utilisateur->inTransaction()
        ) {

            $this->utilisateur->rollBack();
        }


        errorResponse(
            "Erreur lors de la création du compte : " .
            $e->getMessage(),
            500
        );
    }
}

    /*
    |--------------------------------------------------------------------------
    | Modifier utilisateur
    |--------------------------------------------------------------------------
    */

    public function update($id)
    {
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse(
                "ID utilisateur invalide."
            );
        }

        $user = $this->utilisateur->getById($id);

        if (!$user) {
            errorResponse(
                "Utilisateur introuvable.",
                404
            );
        }

        $required = [
            "nom",
            "prenom",
            "email"
        ];

        foreach ($required as $field) {
            if (
                !isset($_POST[$field]) ||
                trim($_POST[$field]) === ""
            ) {
                errorResponse(
                    "Le champ {$field} est obligatoire."
                );
            }
        }

        $email = trim($_POST["email"]);

        /*
        |--------------------------------------------------------------------------
        | Vérifier email
        |--------------------------------------------------------------------------
        */

        if (
            $this->utilisateur->emailExists(
                $email,
                $id
            )
        ) {
            errorResponse(
                "Cet email est déjà utilisé."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Modification
        |--------------------------------------------------------------------------
        */

        $this->utilisateur->update(
    $id,
    [
        "nom" => trim($_POST["nom"]),
        "prenom" => trim($_POST["prenom"]),
        "email" => $email,
        "telephone" => trim($_POST["telephone"] ?? ""),
        "statut" => trim($_POST["statut"] ?? $user["statut"])
    ]
);

        successResponse(
            "Utilisateur modifié avec succès.",
            [
                "id_utilisateur" => $id
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Supprimer utilisateur
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $id = (int)$id;

        if ($id <= 0) {
            errorResponse(
                "ID utilisateur invalide."
            );
        }

        $user = $this->utilisateur->getById($id);

        if (!$user) {
            errorResponse(
                "Utilisateur introuvable.",
                404
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Supprimer
        |--------------------------------------------------------------------------
        */

        $this->utilisateur->delete($id);

        successResponse(
            "Utilisateur supprimé avec succès.",
            [
                "id_utilisateur" => $id
            ]
        );
    }
}