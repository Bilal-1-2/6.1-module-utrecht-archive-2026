<?php
/**
 * Publieke, alleen-lezen API: alle actieve inhoud in één taal.
 * GET /api/content.php?lang=nl
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/i18n.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['fout' => 'Alleen GET is toegestaan.']);
    exit;
}

try {
    $code = isset($_GET['lang']) && is_string($_GET['lang']) ? $_GET['lang'] : '';
    $lang = ($code !== '' ? language_by_code($code) : null) ?? default_language();
    if ($lang === null) {
        throw new RuntimeException('Geen actieve taal ingesteld.');
    }
    $default = default_language();

    $languages = array_map(
        fn ($l) => ['code' => $l['code'], 'naam' => $l['naam'], 'standaard' => (bool) $l['is_standaard']],
        languages()
    );

    // Teksten: gekozen taal, aangevuld met de standaardtaal voor ontbrekende sleutels.
    $texts = [];
    $rows = q(
        'SELECT sleutel, waarde, taal_id FROM teksten WHERE taal_id IN (?, ?) ORDER BY (taal_id = ?) ASC',
        [$lang['id'], $default['id'], $lang['id']]
    )->fetchAll();
    foreach ($rows as $row) {
        if ($row['waarde'] !== '') {
            $texts[$row['sleutel']] = $row['waarde'];
        }
    }

    $video = q(
        'SELECT v.id, v.titel, v.duur_sec, m.bestandsnaam AS bestand, p.bestandsnaam AS poster
         FROM videos v
         LEFT JOIN media m ON m.id = v.media_id
         LEFT JOIN media p ON p.id = v.poster_media_id
         WHERE v.actief = 1 ORDER BY v.id DESC LIMIT 1'
    )->fetch();

    $videoOut = null;
    $stops = [];
    if ($video) {
        $tracks = q(
            'SELECT t.code, t.naam, m.bestandsnaam FROM ondertitels o
             JOIN talen t ON t.id = o.taal_id AND t.actief = 1
             JOIN media m ON m.id = o.media_id
             WHERE o.video_id = ?',
            [$video['id']]
        )->fetchAll();

        $videoOut = [
            'titel'       => $video['titel'],
            'src'         => media_url($video['bestand']),
            'poster'      => media_url($video['poster']),
            'duur'        => (float) $video['duur_sec'],
            'ondertitels' => array_map(fn ($t) => ['lang' => $t['code'], 'label' => $t['naam'], 'src' => media_url($t['bestandsnaam'])], $tracks),
        ];

        // Stops met vertaling in de gekozen taal; anders terugvallen op de standaardtaal.
        $stopRows = q(
            'SELECT s.id, s.tijd_sec, s.kaart_x, s.kaart_y,
                    COALESCE(sv.titel, sd.titel) AS titel,
                    COALESCE(NULLIF(sv.korte_titel, \'\'), NULLIF(sd.korte_titel, \'\'), \'\') AS kort,
                    COALESCE(sv.tekst, sd.tekst) AS tekst,
                    snd.bestandsnaam AS geluid
             FROM stops s
             LEFT JOIN stop_vertalingen sv ON sv.stop_id = s.id AND sv.taal_id = ?
             LEFT JOIN stop_vertalingen sd ON sd.stop_id = s.id AND sd.taal_id = ?
             LEFT JOIN media snd ON snd.id = s.geluid_media_id
             WHERE s.video_id = ? AND s.actief = 1
             ORDER BY s.tijd_sec, s.volgorde',
            [$lang['id'], $default['id'], $video['id']]
        )->fetchAll();

        // Galerij per stop; alt-tekst in de gekozen taal → standaardtaal → omschrijving.
        $gallery = [];
        $imgRows = q(
            'SELECT sa.stop_id, m.bestandsnaam, m.bron,
                    COALESCE(NULLIF(mv.alt_tekst, \'\'), NULLIF(md.alt_tekst, \'\'), m.omschrijving) AS alt
             FROM stop_afbeeldingen sa
             JOIN stops s ON s.id = sa.stop_id AND s.video_id = ? AND s.actief = 1
             JOIN media m ON m.id = sa.media_id
             LEFT JOIN media_vertalingen mv ON mv.media_id = m.id AND mv.taal_id = ?
             LEFT JOIN media_vertalingen md ON md.media_id = m.id AND md.taal_id = ?
             ORDER BY sa.stop_id, sa.volgorde, sa.id',
            [$video['id'], $lang['id'], $default['id']]
        )->fetchAll();
        foreach ($imgRows as $r) {
            $gallery[(int) $r['stop_id']][] = ['src' => media_url($r['bestandsnaam']), 'alt' => $r['alt'], 'bron' => $r['bron']];
        }

        foreach ($stopRows as $s) {
            if ($s['titel'] === null) {
                continue; // stop zonder enige vertaling niet tonen
            }
            $stops[] = [
                'id'           => (int) $s['id'],
                'tijd'         => (float) $s['tijd_sec'],
                'x'            => (float) $s['kaart_x'],
                'y'            => (float) $s['kaart_y'],
                'titel'        => $s['titel'],
                // Naam op de kaart: max. 15 tekens (anders de titel ingekort)
                'kort'         => $s['kort'] !== '' ? $s['kort'] : mb_strimwidth($s['titel'], 0, 15, '…'),
                'tekst'        => $s['tekst'],
                'afbeeldingen' => $gallery[(int) $s['id']] ?? [],
                'geluid'       => media_url($s['geluid']),
            ];
        }
    }

    echo json_encode([
        'lang'      => $lang['code'],
        'languages' => $languages,
        'texts'     => $texts,
        'video'     => $videoOut,
        'stops'     => $stops,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $ex) {
    error_log('[api/content] ' . $ex->getMessage());
    http_response_code(500);
    echo json_encode(['fout' => 'De inhoud kan op dit moment niet worden geladen.']);
}
