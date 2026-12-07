<?php

session_start();

require_once "../../config/cors.php";
require_once "../../helpers/response.php";

if (
    !isset($_SESSION['logged_in']) ||
    $_SESSION['logged_in'] !== true ||
    !isset($_SESSION['id_utilisateur'])
) {
    errorResponse(
        "Utilisateur non connecté.",
        401
    );
    exit;
}

successResponse(
    "Session active.",
    [
        "id_utilisateur" =>
            $_SESSION['id_utilisateur'],

        "id_client" =>
            $_SESSION['id_client'] ?? null,

        "nom" =>
            $_SESSION['nom'] ?? '',

        "prenom" =>
            $_SESSION['prenom'] ?? '',

        "email" =>
            $_SESSION['email'] ?? '',

        "role" =>
            $_SESSION['role'] ?? ''
    ]
);