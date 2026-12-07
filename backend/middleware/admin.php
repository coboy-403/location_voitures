<?php

require_once __DIR__ . "/auth.php";

$role = strtoupper(trim($_SESSION['role'] ?? ''));

if ($role !== "ADMIN") {

    errorResponse(
        "Accès réservé à l'administrateur.",
        403
    );

    exit;
}