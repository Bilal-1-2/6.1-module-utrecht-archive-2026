-- Database-schema Oudegracht-applicatie (MySQL 8 / MariaDB 10.6+)
-- InnoDB, utf8mb4. Foreign keys: RESTRICT, behalve vertalingen (CASCADE).

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS gebruikers (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    naam             VARCHAR(100) NOT NULL,
    email            VARCHAR(190) NOT NULL UNIQUE,
    wachtwoord_hash  VARCHAR(255) NOT NULL,
    rol              ENUM('beheerder', 'redacteur') NOT NULL DEFAULT 'redacteur',
    actief           TINYINT(1) NOT NULL DEFAULT 1,
    laatste_login    DATETIME NULL,
    aangemaakt_op    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS talen (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code          VARCHAR(10) NOT NULL UNIQUE,
    naam          VARCHAR(50) NOT NULL,
    is_standaard  TINYINT(1) NOT NULL DEFAULT 0,
    actief        TINYINT(1) NOT NULL DEFAULT 1,
    volgorde      INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            ENUM('video', 'afbeelding', 'audio', 'ondertitel') NOT NULL,
    bestandsnaam    VARCHAR(100) NOT NULL UNIQUE,
    originele_naam  VARCHAR(255) NOT NULL,
    mime            VARCHAR(100) NOT NULL,
    grootte         INT UNSIGNED NOT NULL,
    omschrijving    VARCHAR(255) NOT NULL DEFAULT '',
    bron            VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'Herkomst, bijv. link naar het beeld in de collectie van Het Utrechts Archief',
    geupload_op     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS videos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titel            VARCHAR(255) NOT NULL,
    media_id         INT UNSIGNED NULL,
    poster_media_id  INT UNSIGNED NULL,
    duur_sec         DECIMAL(8,2) NOT NULL DEFAULT 0,
    actief           TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_videos_media  FOREIGN KEY (media_id)        REFERENCES media(id) ON DELETE RESTRICT,
    CONSTRAINT fk_videos_poster FOREIGN KEY (poster_media_id) REFERENCES media(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ondertitels (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id  INT UNSIGNED NOT NULL,
    taal_id   INT UNSIGNED NOT NULL,
    media_id  INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_ondertitel (video_id, taal_id),
    CONSTRAINT fk_ot_video FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    CONSTRAINT fk_ot_taal  FOREIGN KEY (taal_id)  REFERENCES talen(id)  ON DELETE CASCADE,
    CONSTRAINT fk_ot_media FOREIGN KEY (media_id) REFERENCES media(id)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stops (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    video_id             INT UNSIGNED NOT NULL,
    tijd_sec             DECIMAL(8,2) NOT NULL,
    kaart_x              DECIMAL(5,2) NOT NULL DEFAULT 50,
    kaart_y              DECIMAL(5,2) NOT NULL DEFAULT 50,
    volgorde             INT NOT NULL DEFAULT 0,
    geluid_media_id      INT UNSIGNED NULL,
    actief               TINYINT(1) NOT NULL DEFAULT 0,
    bijgewerkt_op        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_stops_video  FOREIGN KEY (video_id)            REFERENCES videos(id) ON DELETE RESTRICT,
    CONSTRAINT fk_stops_geluid FOREIGN KEY (geluid_media_id)     REFERENCES media(id)  ON DELETE RESTRICT,
    CONSTRAINT chk_kaart CHECK (kaart_x BETWEEN 0 AND 100 AND kaart_y BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stop_vertalingen (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stop_id    INT UNSIGNED NOT NULL,
    taal_id    INT UNSIGNED NOT NULL,
    titel      VARCHAR(120) NOT NULL,
    korte_titel VARCHAR(15) NOT NULL DEFAULT '' COMMENT 'Naam op de kaart, max. 15 tekens',
    tekst      TEXT NOT NULL,
    UNIQUE KEY uq_stop_taal (stop_id, taal_id),
    CONSTRAINT fk_sv_stop FOREIGN KEY (stop_id) REFERENCES stops(id) ON DELETE CASCADE,
    CONSTRAINT fk_sv_taal FOREIGN KEY (taal_id) REFERENCES talen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teksten (
    id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    taal_id  INT UNSIGNED NOT NULL,
    sleutel  VARCHAR(60) NOT NULL,
    waarde   TEXT NOT NULL,
    UNIQUE KEY uq_tekst (sleutel, taal_id),
    CONSTRAINT fk_teksten_taal FOREIGN KEY (taal_id) REFERENCES talen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_pogingen (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email     VARCHAR(190) NOT NULL,
    ip        VARCHAR(45) NOT NULL,
    geslaagd  TINYINT(1) NOT NULL,
    tijdstip  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_email_tijd (email, tijdstip),
    KEY idx_ip_tijd (ip, tijdstip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Afbeeldingen bij een stop (galerij, in volgorde). Eén stop kan meerdere archiefbeelden hebben.
CREATE TABLE IF NOT EXISTS stop_afbeeldingen (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    stop_id   INT UNSIGNED NOT NULL,
    media_id  INT UNSIGNED NOT NULL,
    volgorde  INT NOT NULL DEFAULT 0,
    UNIQUE KEY uq_stop_media (stop_id, media_id),
    CONSTRAINT fk_sa_stop  FOREIGN KEY (stop_id)  REFERENCES stops(id) ON DELETE CASCADE,
    CONSTRAINT fk_sa_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Alt-tekst van een afbeelding per taal (WCAG 1.1.1). Valt terug op de standaardtaal en daarna op media.omschrijving.
CREATE TABLE IF NOT EXISTS media_vertalingen (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    media_id   INT UNSIGNED NOT NULL,
    taal_id    INT UNSIGNED NOT NULL,
    alt_tekst  VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY uq_media_taal (media_id, taal_id),
    CONSTRAINT fk_mv_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE,
    CONSTRAINT fk_mv_taal  FOREIGN KEY (taal_id)  REFERENCES talen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
