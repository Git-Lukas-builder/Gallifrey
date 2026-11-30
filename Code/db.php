<?php
// Verbinding met de MySQL database (standaard XAMPP: gebruiker root, geen wachtwoord)
$pdo = new PDO("mysql:host=localhost;dbname=gallifrey;charset=utf8mb4", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
