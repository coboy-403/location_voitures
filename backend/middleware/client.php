<?php

require_once __DIR__ . "/auth.php";

if ($_SESSION['role'] !== "CLIENT") {
    errorResponse("Accès réservé au client.", 403);
}