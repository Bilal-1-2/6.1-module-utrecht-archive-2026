<?php
/**
 * Importeert het bronmateriaal van Het Utrechts Archief (video, archiefbeelden, teksten) in de database.
 *
 * Gebruik (Docker):
 *   docker exec apache-base php /var/www/html/6.1-module-utrecht-archive-2026/src/database/import-bronmateriaal.php --vervang
 *
 * --vervang      verwijdert eerst alle bestaande stops (nodig als er al stops zijn).
 * --alleen-demo  maakt alleen public/assets/data/demo-content.json opnieuw (database blijft ongewijzigd).
 *
 * Mediabestanden die al bestaan (zelfde bestandsnaam) worden hergebruikt, zodat het script
 * veilig opnieuw kan worden uitgevoerd. Daarna wordt ook public/assets/data/demo-content.json
 * opnieuw gemaakt (wordt gebruikt als de PHP-API niet bereikbaar is).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/i18n.php';

$data = require __DIR__ . '/bronmateriaal.php';
$replace = in_array('--vervang', $argv, true);
$demoOnly = in_array('--alleen-demo', $argv, true);   // alleen demo-content.json opnieuw maken

function out(string $msg): void { fwrite(STDOUT, $msg . PHP_EOL); }
function fail(string $msg): never { fwrite(STDERR, 'FOUT: ' . $msg . PHP_EOL); exit(1); }

$talen = [];
foreach (q('SELECT id, code FROM talen')->fetchAll() as $t) {
    $talen[$t['code']] = (int) $t['id'];
}
foreach (['nl', 'en'] as $code) {
    if (!isset($talen[$code])) { fail("Taal '$code' bestaat niet. Importeer eerst seed.sql."); }
}

$existing = (int) q('SELECT COUNT(*) FROM stops')->fetchColumn();
if ($existing > 0 && !$replace && !$demoOnly) {
    fail("Er zijn al $existing stops. Gebruik --vervang om ze te vervangen door het bronmateriaal.");
}
if (!is_file($data['video']['bestand'])) {
    fail('Video niet gevonden: ' . $data['video']['bestand']);
}
if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
    fail('Uploadmap kan niet worden aangemaakt: ' . UPLOAD_DIR);
}

/** Kopieert een bestand naar uploads/ (als het er nog niet staat) en geeft het media-id terug. */
function import_media(string $source, string $name, string $type, string $mime, string $omschrijving, string $bron = ''): int
{
    $target = UPLOAD_DIR . '/' . $name;
    if (!is_file($target) || filesize($target) !== filesize($source)) {
        if (!copy($source, $target)) { fail("Kopiëren mislukt: $name"); }
    }
    $id = q('SELECT id FROM media WHERE bestandsnaam = ?', [$name])->fetchColumn();
    if ($id) {
        q('UPDATE media SET type = ?, mime = ?, grootte = ?, omschrijving = ?, bron = ? WHERE id = ?',
            [$type, $mime, filesize($target), $omschrijving, $bron, $id]);
        return (int) $id;
    }
    q('INSERT INTO media (type, bestandsnaam, originele_naam, mime, grootte, omschrijving, bron) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$type, $name, $name, $mime, filesize($target), $omschrijving, $bron]);
    return (int) db()->lastInsertId();
}

if (!$demoOnly) {
$pdo = db();
$pdo->beginTransaction();
try {
    // Video
    $v = $data['video'];
    $videoMedia = import_media($v['bestand'], $v['naam'], 'video', 'video/mp4', $v['titel']);
    $videoId = q('SELECT id FROM videos WHERE actief = 1 ORDER BY id DESC LIMIT 1')->fetchColumn();
    if ($videoId) {
        q('UPDATE videos SET titel = ?, media_id = ?, duur_sec = ? WHERE id = ?', [$v['titel'], $videoMedia, $v['duur'], $videoId]);
    } else {
        q('INSERT INTO videos (titel, media_id, duur_sec, actief) VALUES (?, ?, ?, 1)', [$v['titel'], $videoMedia, $v['duur']]);
        $videoId = $pdo->lastInsertId();
    }
    $videoId = (int) $videoId;
    out("Video: {$v['naam']} (media $videoMedia, video $videoId)");

    // Ondertitels
    foreach ($v['ondertitels'] as $code => $vtt) {
        $tmp = tempnam(sys_get_temp_dir(), 'vtt');
        file_put_contents($tmp, $vtt);
        $name = pathinfo($v['naam'], PATHINFO_FILENAME) . "-$code.vtt";
        $mid = import_media($tmp, $name, 'ondertitel', 'text/vtt', 'Ondertitels ' . strtoupper($code));
        unlink($tmp);
        q('INSERT INTO ondertitels (video_id, taal_id, media_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE media_id = VALUES(media_id)',
            [$videoId, $talen[$code], $mid]);
        out("Ondertitels: $name");
    }

    // Afbeeldingen + alt-teksten per taal
    $mediaIds = [];
    foreach ($data['afbeeldingen'] as $file => $img) {
        $src = __DIR__ . '/bronmateriaal/' . $file;
        if (!is_file($src)) { fail("Afbeelding niet gevonden: $src"); }
        $mid = import_media($src, $file, 'afbeelding', 'image/jpeg', $img['nl'], $img['bron']);
        foreach (['nl', 'en'] as $code) {
            q('INSERT INTO media_vertalingen (media_id, taal_id, alt_tekst) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE alt_tekst = VALUES(alt_tekst)',
                [$mid, $talen[$code], $img[$code]]);
        }
        $mediaIds[$file] = $mid;
    }
    out(count($mediaIds) . ' afbeeldingen geïmporteerd.');

    // Stops
    if ($replace) {
        q('DELETE FROM stops');
    }
    foreach ($data['stops'] as $i => $s) {
        q('INSERT INTO stops (video_id, tijd_sec, kaart_x, kaart_y, volgorde, actief) VALUES (?, ?, ?, ?, ?, 1)',
            [$videoId, $s['tijd'], $s['x'], $s['y'], $i + 1]);
        $stopId = (int) $pdo->lastInsertId();
        foreach (['nl', 'en'] as $code) {
            q('INSERT INTO stop_vertalingen (stop_id, taal_id, titel, korte_titel, tekst) VALUES (?, ?, ?, ?, ?)',
                [$stopId, $talen[$code], $s[$code]['titel'], mb_substr($s['kort'][$code] ?? '', 0, 15), $s[$code]['tekst']]);
        }
        foreach ($s['afbeeldingen'] as $n => $file) {
            q('INSERT INTO stop_afbeeldingen (stop_id, media_id, volgorde) VALUES (?, ?, ?)', [$stopId, $mediaIds[$file], $n + 1]);
        }
        out(sprintf('Stop %s  %s  (%d afb.)', format_time((float) $s['tijd']), $s['nl']['titel'], count($s['afbeeldingen'])));
    }

    // Vaste teksten
    foreach ($data['teksten'] as $code => $texts) {
        foreach ($texts as $key => $value) {
            q('INSERT INTO teksten (taal_id, sleutel, waarde) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE waarde = VALUES(waarde)',
                [$talen[$code], $key, $value]);
        }
    }
    $pdo->commit();
} catch (Throwable $ex) {
    $pdo->rollBack();
    fail($ex->getMessage());
}

} // einde databaseimport

// ---------- demo-content.json (terugval zonder PHP) ----------
$demo = [
    '_opmerking' => 'Gegenereerd door database/import-bronmateriaal.php. Wordt alleen gebruikt als de PHP-API niet bereikbaar is.',
    'languages'  => [
        ['code' => 'nl', 'naam' => 'Nederlands', 'standaard' => true],
        ['code' => 'en', 'naam' => 'English', 'standaard' => false],
    ],
    'video' => [
        'titel' => $data['video']['titel'],
        'src'   => 'uploads/' . $data['video']['naam'],
        'poster' => null,
        'duur'  => $data['video']['duur'],
        'ondertitels' => array_map(
            fn ($code) => ['lang' => $code, 'label' => $code === 'en' ? 'English' : 'Nederlands',
                'src' => 'uploads/' . pathinfo($data['video']['naam'], PATHINFO_FILENAME) . "-$code.vtt"],
            array_keys($data['video']['ondertitels'])
        ),
    ],
    'stops' => [],
    'vertalingen' => [],
];
foreach ($data['stops'] as $i => $s) {
    $demo['stops'][] = [
        'id' => $i + 1, 'tijd' => $s['tijd'], 'x' => $s['x'], 'y' => $s['y'], 'geluid' => null,
        'afbeeldingen' => array_map(fn ($f) => ['src' => 'uploads/' . $f, 'bestand' => $f], $s['afbeeldingen']),
    ];
}
foreach (['nl', 'en'] as $code) {
    $texts = [];
    foreach (q('SELECT sleutel, waarde FROM teksten WHERE taal_id = ?', [$talen[$code]])->fetchAll() as $r) {
        $texts[$r['sleutel']] = $r['waarde'];
    }
    $stopsT = [];
    foreach ($data['stops'] as $i => $s) {
        $stopsT[(string) ($i + 1)] = $s[$code] + ['kort' => $s['kort'][$code] ?? ''];
    }
    $alts = [];
    foreach ($data['afbeeldingen'] as $file => $img) {
        $alts[$file] = $img[$code];
    }
    $demo['vertalingen'][$code] = ['stops' => $stopsT, 'texts' => $texts, 'alts' => $alts];
}
$json = json_encode($demo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
file_put_contents(__DIR__ . '/../public/assets/data/demo-content.json', $json . "\n");
out('demo-content.json bijgewerkt.');
out('Klaar.');
