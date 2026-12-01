-- Migratie voor databases die met de eerste versie van schema.sql zijn aangemaakt.
-- Eén afbeelding per stop → galerij (stop_afbeeldingen); alt-tekst per afbeelding en taal (media_vertalingen).
SET NAMES utf8mb4;

ALTER TABLE media ADD COLUMN bron VARCHAR(500) NOT NULL DEFAULT '' AFTER omschrijving;

CREATE TABLE IF NOT EXISTS stop_afbeeldingen (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stop_id   INT UNSIGNED NOT NULL,
    media_id  INT UNSIGNED NOT NULL,
    volgorde  INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_stop_media (stop_id, media_id),
    CONSTRAINT fk_sa_stop  FOREIGN KEY (stop_id)  REFERENCES stops(id) ON DELETE CASCADE,
    CONSTRAINT fk_sa_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_vertalingen (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    media_id   INT UNSIGNED NOT NULL,
    taal_id    INT UNSIGNED NOT NULL,
    alt_tekst  VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY uq_media_taal (media_id, taal_id),
    CONSTRAINT fk_mv_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    CONSTRAINT fk_mv_taal  FOREIGN KEY (taal_id)  REFERENCES talen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bestaande gegevens overzetten
INSERT IGNORE INTO stop_afbeeldingen (stop_id, media_id, volgorde)
    SELECT id, afbeelding_media_id, 1 FROM stops WHERE afbeelding_media_id IS NOT NULL;
INSERT IGNORE INTO media_vertalingen (media_id, taal_id, alt_tekst)
    SELECT s.afbeelding_media_id, sv.taal_id, sv.alt_tekst
    FROM stops s JOIN stop_vertalingen sv ON sv.stop_id = s.id
    WHERE s.afbeelding_media_id IS NOT NULL AND sv.alt_tekst <> '';

ALTER TABLE stops DROP FOREIGN KEY fk_stops_beeld;
ALTER TABLE stops DROP COLUMN afbeelding_media_id;
ALTER TABLE stop_vertalingen DROP COLUMN alt_tekst;
