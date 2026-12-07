<?php

session_start();

require_once "../../config/cors.php";
require_once "../../config/database.php";
require_once "../../helpers/response.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse("Méthode non autorisée.", 405);
}

$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($email) || empty($password)) {
    errorResponse("Email et mot de passe obligatoires.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    errorResponse("Adresse email invalide.");
}

try {

    $database = new Database();
    $db = $database->getConnection();

    $sql = "
    SELECT
        u.id_utilisateur,
        c.id_client,
        u.nom,
        u.prenom,
        u.email,
        u.password,
        u.role,
        u.telephone,
        u.statut
    FROM Utilisateur u
    LEFT JOIN Client c
        ON c.id_utilisateur = u.id_utilisateur
    WHERE u.email = ?
    LIMIT 1
";

    $stmt = $db->prepare($sql);
    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        errorResponse("Email ou mot de passe incorrect.");
    }

    if (!password_verify($password, $user['password'])) {
        errorResponse("Email ou mot de passe incorrect.");
    }

    if (strtolower($user['statut']) !== 'actif') {
        errorResponse("Votre compte est désactivé.");
    }

    session_regenerate_id(true);

    $_SESSION['logged_in'] = true;
    $_SESSION['id_utilisateur'] = $user['id_utilisateur'];
    $_SESSION['id_client'] =!empty($user['id_client'])? (int)$user['id_client']: null;
    $_SESSION['nom'] = $user['nom'];
    $_SESSION['prenom'] = $user['prenom'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = strtoupper($user['role']);

    unset($user['password']);

    successResponse(
        "Connexion réussie.",
        [
            "user" => $user
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());

    errorResponse("Erreur interne du serveur.", 500);

}