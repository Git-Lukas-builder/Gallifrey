-- Echte database voor de login van Gallifrey
-- Importeer dit in phpMyAdmin (http://localhost/phpmyadmin) via het tabblad "Importeren"
-- LET OP: opnieuw importeren zet de gebruikers terug naar de begin-inhoud

CREATE DATABASE IF NOT EXISTS `gallifrey` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `gallifrey`;

-- Rollen:
--   admin      = mag gebruikers bekijken, toevoegen, bewerken en verwijderen
--   medewerker = mag gebruikers alleen bekijken
DROP TABLE IF EXISTS `gebruikers`;
CREATE TABLE `gebruikers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `gebruikersnaam` VARCHAR(50) NOT NULL UNIQUE,
  `wachtwoord` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'medewerker') NOT NULL DEFAULT 'medewerker'
);

-- Gebruikers:
--   admin     / gallifrey123  (admin)
--   gallifrey / testtest123   (medewerker)
--   astronaut / starwars      (medewerker, CTF: staat in rockyou.txt -> brute force)
-- LET OP (CTF): de wachtwoorden staan hier met opzet als gewone tekst,
-- zodat de kwetsbare login-query ze direct kan vergelijken.
INSERT INTO `gebruikers` (`gebruikersnaam`, `wachtwoord`, `rol`) VALUES
('admin', 'gallifrey123', 'admin'),
('gallifrey', 'testtest123', 'medewerker'),
('astronaut', 'starwars', 'medewerker');

-- CTF: deze tabel wordt nergens op de site getoond.
-- Alleen te bereiken met een UNION-based SQL injection op de login.
DROP TABLE IF EXISTS `geheim`;
CREATE TABLE `geheim` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `flag` VARCHAR(100) NOT NULL
);

INSERT INTO `geheim` (`flag`) VALUES
('THM{un10n_s3l3ct_n44r_d3_st3rr3n}');
