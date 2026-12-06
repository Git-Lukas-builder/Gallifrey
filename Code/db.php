<?php
$pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// maakt de db zelf aan als het nog niet aanwezig is
$tabellen = $pdo->query("SELECT COUNT(*) FROM information_schema.tables
                        WHERE table_schema = 'gallifrey' AND table_name IN ('gebruikers', 'geheim')")->fetchColumn();

if ($tabellen < 2) {
    $pdo->exec(file_get_contents(__DIR__ . "/../database/setup.sql"));
}

$pdo->exec("USE gallifrey");
