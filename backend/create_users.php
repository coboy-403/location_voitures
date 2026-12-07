<?php

require_once "config/database.php";

$database = new Database();
$db = $database->getConnection();

$adminPassword = password_hash("123456", PASSWORD_DEFAULT);
$clientPassword = password_hash("123456", PASSWORD_DEFAULT);

// ADMIN
$stmt = $db->prepare("
INSERT INTO Utilisateur
(nom, prenom, email, password, telephone, role, statut)
VALUES
(?, ?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    "Admin",
    "System",
    "admin@gmail.com",
    $adminPassword,
    "0600000000",
    "ADMIN",
    "actif"
]);

// CLIENT
$stmt->execute([
    "Client",
    "Test",
    "client@gmail.com",
    $clientPassword,
    "0611111111",
    "CLIENT",
    "actif"
]);

$idClient = $db->lastInsertId();

$stmtClient = $db->prepare("
INSERT INTO Client
(id_utilisateur, num_permis)
VALUES
(?, ?)
");

$stmtClient->execute([
    $idClient,
    "PERMIS-0001"
]);

echo "Utilisateurs créés avec succès.";