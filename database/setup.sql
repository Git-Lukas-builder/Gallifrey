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
-- De wachtwoorden staan hier als hash (versleuteld), niet als gewone tekst
INSERT INTO `gebruikers` (`gebruikersnaam`, `wachtwoord`, `rol`) VALUES
('admin', '$2y$10$HyOhM2k5W47M.YJPpbcrWOiWSvEOQTamvKH8E9F2jUGSYlST0HxDC', 'admin'),
('gallifrey', '$2y$10$UvimV9yyYu7Z49L8EgFwoeQYuydAfSrQ/L402kd5AODWzE1zfDgui', 'medewerker');
