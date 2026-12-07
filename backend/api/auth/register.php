<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse("Méthode non autorisée.", 405);
}

$nom             = trim($_POST['nom'] ?? '');
$prenom          = trim($_POST['prenom'] ?? '');
$email           = trim($_POST['email'] ?? '');
$password        = trim($_POST['password'] ?? '');
$telephone       = trim($_POST['telephone'] ?? '');
$num_permis      = trim($_POST['num_permis'] ?? '');
$date_naissance  = trim($_POST['date_naissance'] ?? '');
$adresse         = trim($_POST['adresse'] ?? '');
$ville           = trim($_POST['ville'] ?? '');
$code_postal     = trim($_POST['code_postal'] ?? '');

if (
    empty($nom) ||
    empty($prenom) ||
    empty($email) ||
    empty($password) ||
    empty($telephone) ||
    empty($num_permis) ||
    empty($date_naissance) ||
    empty($adresse) ||
    empty($ville) ||
    empty($code_postal)
) {
    errorResponse("Tous les champs sont obligatoires.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    errorResponse("Adresse email invalide.");
}

if (strlen($password) < 6) {
    errorResponse("Le mot de passe doit contenir au moins 6 caractères.");
}

try {

    $database = new Database();
    $db = $database->getConnection();

    $db->beginTransaction();

    // Vérifier email
    $stmt = $db->prepare("
        SELECT id_utilisateur
        FROM Utilisateur
        WHERE email = ?
    ");

    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        $db->rollBack();
        errorResponse("Cet email existe déjà.");
    }

    // Vérifier permis
    $stmt = $db->prepare("
        SELECT id_client
        FROM Client
        WHERE num_permis = ?
    ");

    $stmt->execute([$num_permis]);

    if ($stmt->fetch()) {
        $db->rollBack();
        errorResponse("Numéro de permis déjà utilisé.");
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Utilisateur
    $stmt = $db->prepare("
        INSERT INTO Utilisateur
        (
            nom,
            prenom,
            email,
            password,
            role,
            telephone,
            statut
        )
        VALUES
        (
            ?, ?, ?, ?, 'CLIENT', ?, 'actif'
        )
    ");

    $stmt->execute([
        $nom,
        $prenom,
        $email,
        $passwordHash,
        $telephone
    ]);

    $id_utilisateur = $db->lastInsertId();

    // Client
    $stmt = $db->prepare("
        INSERT INTO Client
        (
            num_permis,
            date_inscription,
            date_naissance,
            adresse,
            ville,
            code_postal,
            fidelite,
            id_utilisateur
        )
        VALUES
        (
            ?, CURDATE(), ?, ?, ?, ?, 0, ?
        )
    ");

    $stmt->execute([
        $num_permis,
        $date_naissance,
        $adresse,
        $ville,
        $code_postal,
        $id_utilisateur
    ]);

    $id_client = $db->lastInsertId();

    $db->commit();

    successResponse(
        "Inscription réussie.",
        [
            "id_utilisateur" => $id_utilisateur,
            "id_client" => $id_client
        ]
    );

} catch (PDOException $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    errorResponse("Erreur interne du serveur.",500);
}