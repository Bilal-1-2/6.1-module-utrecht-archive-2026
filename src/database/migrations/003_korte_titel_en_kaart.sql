-- Korte naam per stop (max. 15 tekens) voor het label op de kaart.
SET NAMES utf8mb4;
ALTER TABLE stop_vertalingen ADD COLUMN korte_titel VARCHAR(15) NOT NULL DEFAULT '' AFTER titel;
