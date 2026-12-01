# De Oudegracht – Het Utrechts Archief

Interactieve webapplicatie over de Oudegracht voor het touchscherm/digibord in de expositie van Het Utrechts Archief,
met een eenvoudig CMS voor medewerkers. Individueel project, Grafisch Lyceum Utrecht (2026).

- **Bezoekersapplicatie**: video als basis, start-pop-up, attract mode, tijdlijn met stops, slepen over het beeld,
  hotspots met info-paneel, mini-map, colofon, taalkeuze (NL/EN), geluid (standaard uit), ondertitels en een
  automatische reset na 60 seconden zonder aanraking.
- **CMS**: inloggen, stops (tijd, kaartpositie, teksten per taal, afbeelding, geluid, publiceren), video en media,
  teksten, talen en gebruikers (alleen beheerder).

De film is een fragment uit ‘Utrecht, zooals u het niet kent’ (Polygoon, 1929): een vaart van de Gaardbrug tot onder de Stadhuisbrug. Bij elke locatie uit het bronmateriaal verschijnt een gouden knop met het eerste archiefbeeld; het paneel toont de tekst en een galerij. Zonder videobestand valt de applicatie terug op een **getekende demo-film**. De Engelse teksten en de teksten bij Café De Postillon en Lijnmarkt zijn
door de maker geschreven en moeten door Het Utrechts Archief worden gecontroleerd.

## Techniek

HTML5, CSS3 en vanilla JavaScript (ES-modules, geen build-stap) · PHP 8.2+ met PDO · MySQL 8 / MariaDB 10.6+.
Zie het technisch ontwerp (`detailed-Technisch_Ontwerp.docx`) en de projectdocumenten (PDF).

```
src/
  database/   schema.sql, seed.sql (startinhoud)
  includes/   config, database, auth, CSRF, uploads, CMS-layout (buiten de webroot)
  public/     index.html (applicatie), assets/, api/, cms/, uploads/
```

## Installatie in de Docker-omgeving (`c:\sites\base`)

De projectmap staat in `html/`, dus de applicatie draait op
**http://localhost/6.1-module-utrecht-archive-2026/src/public/** (de projectmap zelf stuurt daar ook naartoe).
Paden worden automatisch bepaald; er is geen aparte instelling voor de submap nodig.

1. Start Docker: `docker compose up -d` in `c:\sites\base`.
2. Maak de database en een eigen databasegebruiker met minimale rechten aan
   (via phpMyAdmin op http://localhost/phpmyadmin of met de terminal):

   ```sql
   CREATE DATABASE oudegracht CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'oudegracht_app'@'%' IDENTIFIED BY 'kies-een-sterk-wachtwoord';
   GRANT SELECT, INSERT, UPDATE, DELETE ON oudegracht.* TO 'oudegracht_app'@'%';
   ```

3. Importeer eerst `src/database/schema.sql` en daarna `src/database/seed.sql` in de database `oudegracht`:

   ```bash
   cat src/database/schema.sql src/database/seed.sql | docker exec -i base-mysql_db-1 mysql -uroot -proot oudegracht
   ```

   Bestaande database van vóór de galerij? Voer dan eenmalig `src/database/migrations/002_galerij_en_alt_per_taal.sql` uit.

4. Kopieer `src/includes/config.local.example.php` naar `src/includes/config.local.php` en vul het wachtwoord in.
   Gebruik als host `mysql_db` (de naam van de MySQL-service in Docker). Dit bestand staat niet in Git.
5. Importeer het bronmateriaal (film, archiefbeelden met alt-teksten NL/EN, teksten van de 9 locaties):

   ```bash
   MSYS_NO_PATHCONV=1 docker exec apache-base php /var/www/html/6.1-module-utrecht-archive-2026/src/database/import-bronmateriaal.php --vervang
   ```

   De inhoud staat in `src/database/bronmateriaal.php`, de verkleinde beelden in `src/database/bronmateriaal/`
   en de film in `src/img-vid/`. Het script kopieert alles naar `uploads/` (zonder uploadlimiet) en kan opnieuw
   worden uitgevoerd; `--vervang` overschrijft dan wel wijzigingen in stops die in het CMS zijn gemaakt.
6. Controleer http://localhost/6.1-module-utrecht-archive-2026/src/public/api/health.php → `{"status":"ok"}`.
7. Ga naar `…/src/public/cms/setup.php` en maak het eerste beheerdersaccount aan. Daarna werkt die pagina niet meer.

### Uploadlimiet

De standaard PHP-instelling in de Docker-image staat uploads tot **2 MB** toe. Voor de video is meer nodig.
Voeg in de Docker-omgeving bijvoorbeeld een bestand `apache/uploads.ini` toe met

```ini
upload_max_filesize = 700M
post_max_size = 710M
```

en kopieer het in `apache.dockerfile` naar `/usr/local/etc/php/conf.d/`, daarna `docker compose up -d --build`.
Het CMS toont de actuele limiet op de pagina *Video en media*.

## Productie

- Maak `src/public` de document root. `src/includes` en `src/database` zijn dan niet via het web bereikbaar.
- HTTPS is verplicht (de sessiecookie wordt dan automatisch `Secure` en HSTS wordt meegestuurd).
- `src/public/uploads/.htaccess` blokkeert het uitvoeren van scripts in de uploadmap (vereist `AllowOverride`);
  zet dit anders in de Apache-config.
- Zet `display_errors` uit; fouten worden gelogd en niet aan bezoekers getoond.
- Start het digibord in Chrome/Edge kioskmodus op de URL van `src/public/`.

## Bediening (bezoeker)

| Actie | Touch | Toetsenbord |
|---|---|---|
| Starten / uitleg sluiten | Start | Enter, Escape |
| Afspelen / pauzeren | knop of tik op het beeld | Spatie |
| Vorige / volgende stop | pijlknoppen, genummerde stopknoppen, kaartpunten | ← / → |
| Door de film bewegen | slepen over het beeld of de tijdlijn | tijdlijn: pijltjes, PageUp/Down, Home/End |
| Meer informatie | gouden knop in beeld | Tab + Enter |

Na 50 seconden zonder aanraking verschijnt een waarschuwing; na 60 seconden gaat de applicatie terug naar het
begin (standaardtaal, geluid uit, film opnieuw, start-pop-up).
