<?php
// Verbinding met MySQL (standaard XAMPP: gebruiker root, geen wachtwoord)
$pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Bestaat de database met de gebruikerstabel nog niet (bijv. op een andere computer)?
// Dan wordt hij automatisch aangemaakt met database/setup.sql
$bestaat = $pdo->query("SELECT COUNT(*) FROM information_schema.tables
                        WHERE table_schema = 'gallifrey' AND table_name = 'gebruikers'")->fetchColumn();

if (!$bestaat) {
    $pdo->exec(file_get_contents(__DIR__ . "/../database/setup.sql"));
}

$pdo->exec("USE gallifrey");
