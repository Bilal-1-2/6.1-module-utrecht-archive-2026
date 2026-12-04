<?php
/**
 * Stops beheren: overzicht, aanmaken, wijzigen, publiceren/concept en verwijderen (F12).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

$user  = require_login();
$video = active_video();
$langs = languages(false);
$default = default_language();
$self  = url('cms/stops.php');

// ---------- POST-acties ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actie = post_str('actie', 20);
    $id = post_int('id');

    if ($actie === 'publiceer' && $id !== null) {
        q('UPDATE stops SET actief = 1 - actief WHERE id = ?', [$id]);
        $now = (int) q('SELECT actief FROM stops WHERE id = ?', [$id])->fetchColumn();
        flash($now ? 'De stop is gepubliceerd en staat nu in de applicatie.' : 'De stop is teruggezet naar concept en is niet meer zichtbaar in de applicatie.');
        redirect($self);
    }
    if ($actie === 'verwijder' && $id !== null) {
        q('DELETE FROM stops WHERE id = ?', [$id]);
        flash('De stop is verwijderd.');
        redirect($self);
    }
}

$actie = $_GET['actie'] ?? 'lijst';
$editId = get_int('id');

// ---------- Formulier: nieuw of bewerken ----------
if ($actie === 'nieuw' || $actie === 'bewerk') {
    if (!$video) {
        flash('Stel eerst de video in voordat je stops toevoegt.', 'fout');
        redirect(url('cms/media.php'));
    }

    $stop = [
        'id' => null, 'tijd_sec' => 0, 'kaart_x' => 50, 'kaart_y' => 50, 'volgorde' => 0,
        'geluid_media_id' => null, 'actief' => 0,
    ];
    $trans = [];
    $gallery = [];   // media-id's in volgorde
    if ($actie === 'bewerk') {
        $row = $editId !== null ? q('SELECT * FROM stops WHERE id = ?', [$editId])->fetch() : false;
        if (!$row) {
            flash('Deze stop bestaat niet (meer).', 'fout');
            redirect($self);
        }
        $stop = $row;
        foreach (q('SELECT * FROM stop_vertalingen WHERE stop_id = ?', [$editId])->fetchAll() as $t) {
            $trans[(int) $t['taal_id']] = $t;
        }
        $gallery = array_map('intval', q('SELECT media_id FROM stop_afbeeldingen WHERE stop_id = ? ORDER BY volgorde, id', [$editId])->fetchAll(PDO::FETCH_COLUMN));
    }

    $errors = [];
    $tijdInput = format_time((float) $stop['tijd_sec']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('actie', 20) === 'opslaan') {
        $tijdInput = post_str('tijd', 20);
        $tijd = parse_time($tijdInput);
        $kx = filter_var($_POST['kaart_x'] ?? '', FILTER_VALIDATE_FLOAT);
        $ky = filter_var($_POST['kaart_y'] ?? '', FILTER_VALIDATE_FLOAT);
        $stop['volgorde'] = post_int('volgorde') ?? 0;
        $stop['actief'] = isset($_POST['actief']) ? 1 : 0;
        $stop['geluid_media_id'] = post_int('geluid_media_id');
        // Galerij: vaste vakken (afbeelding_1..N) in volgorde; lege vakken en dubbele keuzes vallen weg.
        $gallery = [];
        for ($n = 1; $n <= GALERIJ_VAKKEN; $n++) {
            $mid = post_int('afbeelding_' . $n);
            if ($mid !== null && !in_array($mid, $gallery, true)) {
                $gallery[] = $mid;
            }
        }

        if ($tijd === null) {
            $errors['tijd'] = 'Vul het tijdstip in als minuten:seconden, bijvoorbeeld 1:20.';
        } elseif ((float) $video['duur_sec'] > 0 && $tijd > (float) $video['duur_sec']) {
            $errors['tijd'] = 'Het tijdstip ligt na het einde van de video (' . format_time((float) $video['duur_sec']) . ').';
        } else {
            $stop['tijd_sec'] = $tijd;
        }
        if ($kx === false || $kx < 0 || $kx > 100 || $ky === false || $ky < 0 || $ky > 100) {
            $errors['kaart_x'] = 'De positie op de kaart moet tussen 0 en 100 liggen.';
        } else {
            $stop['kaart_x'] = $kx;
            $stop['kaart_y'] = $ky;
        }

        // Teksten per taal
        foreach ($langs as $l) {
            $lid = (int) $l['id'];
            $trans[$lid] = [
                'titel' => post_str('titel_' . $lid, 120),
                'korte_titel' => post_str('kort_' . $lid, 15),
                'tekst' => post_str('tekst_' . $lid, 5000),
            ];
            $t = $trans[$lid];
            $isDefault = $default && $lid === (int) $default['id'];
            if ($isDefault && $t['titel'] === '') {
                $errors['titel_' . $lid] = 'Vul een titel in (' . $l['naam'] . ').';
            }
            if ($isDefault && $t['tekst'] === '') {
                $errors['tekst_' . $lid] = 'Vul een tekst in (' . $l['naam'] . ').';
            }
            if (!$isDefault && ($t['titel'] === '') !== ($t['tekst'] === '')) {
                $errors['titel_' . $lid] = 'Vul voor ' . $l['naam'] . ' zowel titel als tekst in, of laat beide leeg.';
            }
        }

        // Uploads (worden aan de mediabibliotheek toegevoegd, ook als er elders nog een fout is)
        $newAlt = post_str('nieuwe_alt', 255);
        $hasNewImage = ($_FILES['afbeelding_upload']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasNewImage && $newAlt === '') {
            $errors['nieuwe_alt'] = 'Vul een alt-tekst in bij de nieuwe afbeelding: een korte beschrijving voor bezoekers die het beeld niet kunnen zien.';
        } else {
            $up = handle_upload('afbeelding_upload', 'afbeelding', $newAlt);
            if (isset($up['fout'])) { $errors['afbeelding_upload'] = 'Afbeelding: ' . $up['fout']; }
            elseif (isset($up['id'])) {
                if ($default) {
                    q('INSERT INTO media_vertalingen (media_id, taal_id, alt_tekst) VALUES (?, ?, ?)', [$up['id'], $default['id'], $newAlt]);
                }
                $gallery[] = $up['id'];
            }
        }
        $up = handle_upload('geluid_upload', 'audio', 'Geluid bij stop');
        if (isset($up['fout'])) { $errors['geluid_upload'] = 'Geluid: ' . $up['fout']; }
        elseif (isset($up['id'])) { $stop['geluid_media_id'] = $up['id']; }

        foreach ($gallery as $n => $mid) {
            if (!media_exists($mid, 'afbeelding')) {
                $errors['afbeelding_' . ($n + 1)] = 'Kies een bestaande afbeelding.';
            } elseif ($default && media_alt($mid, (int) $default['id']) === '') {
                $errors['afbeelding_' . ($n + 1)] = 'Afbeelding ' . ($n + 1) . ' heeft nog geen alt-tekst. Vul die in bij Video en media.';
            }
        }
        if (count($gallery) > GALERIJ_VAKKEN) {
            $errors['afbeelding_upload'] = 'Er passen maximaal ' . GALERIJ_VAKKEN . ' afbeeldingen bij een stop. Maak eerst een vak leeg.';
        }
        if ($stop['geluid_media_id'] !== null && !media_exists((int) $stop['geluid_media_id'], 'audio')) {
            $errors['geluid_media_id'] = 'Kies een bestaand geluid.';
        }

        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $params = [$stop['tijd_sec'], $stop['kaart_x'], $stop['kaart_y'], $stop['volgorde'],
                    $stop['geluid_media_id'], $stop['actief']];
                if ($stop['id']) {
                    q('UPDATE stops SET tijd_sec = ?, kaart_x = ?, kaart_y = ?, volgorde = ?,
                       geluid_media_id = ?, actief = ? WHERE id = ?', [...$params, $stop['id']]);
                    $stopId = (int) $stop['id'];
                } else {
                    q('INSERT INTO stops (tijd_sec, kaart_x, kaart_y, volgorde, geluid_media_id, actief, video_id)
                       VALUES (?, ?, ?, ?, ?, ?, ?)', [...$params, $video['id']]);
                    $stopId = (int) $pdo->lastInsertId();
                }
                foreach ($trans as $lid => $t) {
                    if ($t['titel'] === '' && $t['tekst'] === '') {
                        q('DELETE FROM stop_vertalingen WHERE stop_id = ? AND taal_id = ?', [$stopId, $lid]);
                        continue;
                    }
                    q('INSERT INTO stop_vertalingen (stop_id, taal_id, titel, korte_titel, tekst) VALUES (?, ?, ?, ?, ?)
                       ON DUPLICATE KEY UPDATE titel = VALUES(titel), korte_titel = VALUES(korte_titel), tekst = VALUES(tekst)',
                        [$stopId, $lid, $t['titel'], $t['korte_titel'], $t['tekst']]);
                }
                q('DELETE FROM stop_afbeeldingen WHERE stop_id = ?', [$stopId]);
                foreach ($gallery as $n => $mid) {
                    q('INSERT INTO stop_afbeeldingen (stop_id, media_id, volgorde) VALUES (?, ?, ?)', [$stopId, $mid, $n + 1]);
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            flash($stop['actief'] ? 'De stop is opgeslagen en gepubliceerd.' : 'De stop is opgeslagen als concept.');
            redirect($self);
        }
    }

    // Andere stops voor de kaart (ter oriëntatie)
    $others = q('SELECT id, kaart_x AS x, kaart_y AS y, tijd_sec FROM stops WHERE video_id = ? ORDER BY tijd_sec, volgorde', [$video['id']])->fetchAll();
    $others = array_map(fn ($o) => ['x' => (float) $o['x'], 'y' => (float) $o['y'], 'self' => (int) $o['id'] === (int) $stop['id']], $others);

    $title = $stop['id'] ? 'Stop bewerken' : 'Nieuwe stop';
    cms_header($title, 'stops', $user);
    form_errors($errors);
    $maxUpload = php_upload_limit();
    ?>
    <p><a href="<?= e($self) ?>">← Terug naar alle stops</a></p>
    <form method="post" enctype="multipart/form-data" class="form form--wide" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="actie" value="opslaan">

      <div class="grid-2">
        <fieldset class="card">
          <legend>Wanneer in de video?</legend>
          <?php if ($video['bestand']): ?>
            <video class="preview-video" id="preview-video" src="<?= e(media_url($video['bestand'])) ?>" controls preload="metadata" muted></video>
            <button class="btn" type="button" data-take-time="#tijd" data-video="#preview-video">Huidige tijd van de video overnemen</button>
          <?php else: ?>
            <p class="hint">Er is nog geen videobestand gekoppeld; vul het tijdstip zelf in. De ingestelde duur is <?= e(format_time((float) $video['duur_sec'])) ?>.</p>
          <?php endif; ?>
          <div class="field">
            <label for="tijd">Tijdstip (minuten:seconden)</label>
            <p class="hint" id="tijd-hint">Bijvoorbeeld 1:20. Op dit moment verschijnt de knop in beeld.</p>
            <input id="tijd" name="tijd" type="text" inputmode="decimal" required value="<?= e($tijdInput) ?>" aria-describedby="tijd-hint"<?= isset($errors['tijd']) ? ' aria-invalid="true"' : '' ?>>
          </div>
          <div class="field">
            <label for="volgorde">Volgorde bij gelijk tijdstip</label>
            <input id="volgorde" name="volgorde" type="number" step="1" value="<?= (int) $stop['volgorde'] ?>">
          </div>
          <div class="field field--check">
            <input id="actief" name="actief" type="checkbox" value="1"<?= $stop['actief'] ? ' checked' : '' ?>>
            <label for="actief">Gepubliceerd (zichtbaar in de applicatie)</label>
          </div>
        </fieldset>

        <fieldset class="card">
          <legend>Positie op de mini-map</legend>
          <p class="hint" id="kaart-hint">Tik of klik op de kaart, of vul de getallen in (0 = links/boven, 100 = rechts/onder).</p>
          <svg class="map-picker" id="map-picker" viewBox="0 0 100 100" preserveAspectRatio="none" data-points="<?= e(json_encode($others)) ?>" data-x="#kaart_x" data-y="#kaart_y" role="img" aria-label="Kaart van de route; de gekozen positie is gemarkeerd"></svg>
          <div class="grid-2 grid-2--tight">
            <div class="field">
              <label for="kaart_x">Horizontaal (x)</label>
              <input id="kaart_x" name="kaart_x" type="number" min="0" max="100" step="0.1" value="<?= e((string) (float) $stop['kaart_x']) ?>" aria-describedby="kaart-hint"<?= isset($errors['kaart_x']) ? ' aria-invalid="true"' : '' ?>>
            </div>
            <div class="field">
              <label for="kaart_y">Verticaal (y)</label>
              <input id="kaart_y" name="kaart_y" type="number" min="0" max="100" step="0.1" value="<?= e((string) (float) $stop['kaart_y']) ?>" aria-describedby="kaart-hint">
            </div>
          </div>
        </fieldset>
      </div>

      <?php foreach ($langs as $l):
          $lid = (int) $l['id'];
          $t = $trans[$lid] ?? ['titel' => '', 'tekst' => ''];
          $isDefault = $default && $lid === (int) $default['id']; ?>
        <fieldset class="card" lang="<?= e($l['code']) ?>">
          <legend><?= e($l['naam']) ?><?= $isDefault ? ' (standaardtaal, verplicht)' : ' (optioneel)' ?><?= $l['actief'] ? '' : ' – taal staat uit' ?></legend>
          <div class="field">
            <label for="titel_<?= $lid ?>">Titel</label>
            <input id="titel_<?= $lid ?>" name="titel_<?= $lid ?>" type="text" maxlength="120" value="<?= e($t['titel']) ?>"<?= isset($errors['titel_' . $lid]) ? ' aria-invalid="true"' : '' ?>>
          </div>
          <div class="field">
            <label for="kort_<?= $lid ?>">Korte naam op de kaart</label>
            <p class="hint" id="kort-hint-<?= $lid ?>">Maximaal 15 tekens, bijvoorbeeld "Maartensbrug". Leeg = de titel wordt ingekort.</p>
            <input id="kort_<?= $lid ?>" name="kort_<?= $lid ?>" type="text" maxlength="15" value="<?= e($t['korte_titel'] ?? '') ?>" aria-describedby="kort-hint-<?= $lid ?>">
          </div>
          <div class="field">
            <label for="tekst_<?= $lid ?>">Tekst</label>
            <p class="hint" id="tekst-hint-<?= $lid ?>">Kort en eenvoudig (taalniveau B1). Een lege regel begint een nieuwe alinea.</p>
            <textarea id="tekst_<?= $lid ?>" name="tekst_<?= $lid ?>" rows="5" maxlength="5000" aria-describedby="tekst-hint-<?= $lid ?>"<?= isset($errors['tekst_' . $lid]) ? ' aria-invalid="true"' : '' ?>><?= e($t['tekst']) ?></textarea>
          </div>
        </fieldset>
      <?php endforeach; ?>

      <fieldset class="card">
        <legend>Archiefbeelden (optioneel, maximaal <?= GALERIJ_VAKKEN ?>)</legend>
        <p class="hint">Het eerste beeld verschijnt in de gouden knop in de film. In het paneel kan de bezoeker tussen de beelden wisselen.
          Alt-teksten (per taal) en de bronvermelding beheer je bij <a href="<?= e(url('cms/media.php#bibliotheek')) ?>">Video en media</a>.</p>
        <div class="gallery-slots">
          <?php for ($n = 1; $n <= GALERIJ_VAKKEN; $n++):
              $sel = $gallery[$n - 1] ?? null;
              $thumb = $sel ? q('SELECT bestandsnaam FROM media WHERE id = ? AND type = ?', [$sel, 'afbeelding'])->fetchColumn() : null; ?>
            <div class="field gallery-slot">
              <?php if ($thumb): ?><img src="<?= e(media_url($thumb)) ?>" alt="" class="gallery-slot__img"><?php endif; ?>
              <label for="afbeelding_<?= $n ?>">Beeld <?= $n ?><?= $n === 1 ? ' (in de knop)' : '' ?></label>
              <?= media_select('afbeelding_' . $n, 'afbeelding', $sel, '— leeg —') ?>
            </div>
          <?php endfor; ?>
        </div>
        <div class="grid-2">
          <div class="field">
            <label for="afbeelding_upload">Nieuwe afbeelding toevoegen</label>
            <p class="hint" id="img-hint">JPG, PNG of WebP, maximaal <?= e(format_bytes(min(10 * 1024 * 1024, $maxUpload ?: PHP_INT_MAX))) ?>. Komt achteraan in de rij.</p>
            <input id="afbeelding_upload" name="afbeelding_upload" type="file" accept=".jpg,.jpeg,.png,.webp" aria-describedby="img-hint"<?= isset($errors['afbeelding_upload']) ? ' aria-invalid="true"' : '' ?>>
          </div>
          <div class="field">
            <label for="nieuwe_alt">Alt-tekst van de nieuwe afbeelding (<?= e($default['naam'] ?? '') ?>)</label>
            <p class="hint" id="nieuwe-alt-hint">Beschrijf wat er te zien is. Verplicht als je een afbeelding uploadt.</p>
            <input id="nieuwe_alt" name="nieuwe_alt" type="text" maxlength="255" value="<?= e(post_str('nieuwe_alt', 255)) ?>" aria-describedby="nieuwe-alt-hint"<?= isset($errors['nieuwe_alt']) ? ' aria-invalid="true"' : '' ?>>
          </div>
        </div>
      </fieldset>

      <div class="grid-2">
        <fieldset class="card">
          <legend>Geluid (optioneel)</legend>
          <div class="field">
            <label for="geluid_media_id">Kies uit de mediabibliotheek</label>
            <?= media_select('geluid_media_id', 'audio', $stop['geluid_media_id'] !== null ? (int) $stop['geluid_media_id'] : null) ?>
          </div>
          <div class="field">
            <label for="geluid_upload">Of upload een nieuw geluid</label>
            <p class="hint" id="snd-hint">MP3, OGG of WAV. Geen muziek; kort geluid of gesproken tekst. Zorg dat de inhoud ook in de tekst staat.</p>
            <input id="geluid_upload" name="geluid_upload" type="file" accept=".mp3,.ogg,.wav" aria-describedby="snd-hint">
          </div>
        </fieldset>
      </div>

      <div class="actions actions--sticky">
        <button class="btn btn--primary" type="submit">Opslaan</button>
        <a class="btn" href="<?= e($self) ?>">Annuleren</a>
      </div>
    </form>
    <?php
    cms_footer();
    exit;
}

// ---------- Overzicht ----------
$stops = q(
    'SELECT s.id, s.tijd_sec, s.kaart_x, s.kaart_y, s.actief, s.geluid_media_id, sv.titel,
            (SELECT COUNT(*) FROM stop_afbeeldingen sa WHERE sa.stop_id = s.id) AS n_afb,
            (SELECT GROUP_CONCAT(t.code ORDER BY t.volgorde SEPARATOR ", ") FROM stop_vertalingen v JOIN talen t ON t.id = v.taal_id WHERE v.stop_id = s.id) AS talen
     FROM stops s
     LEFT JOIN stop_vertalingen sv ON sv.stop_id = s.id AND sv.taal_id = ?
     ORDER BY s.tijd_sec, s.volgorde',
    [$default['id'] ?? 0]
)->fetchAll();

cms_header('Stops', 'stops', $user);
?>
<p class="lead">Een stop is een moment in de video met extra informatie. Op dat moment verschijnt een gouden knop in beeld en een punt op de mini-map.</p>
<div class="actions">
  <a class="btn btn--primary" href="<?= e($self . '?actie=nieuw') ?>">Nieuwe stop</a>
</div>
<?php if (!$stops): ?>
  <p>Er zijn nog geen stops.</p>
<?php else: ?>
<table class="table">
  <thead>
    <tr><th scope="col">Tijd</th><th scope="col">Titel</th><th scope="col">Talen</th><th scope="col">Media</th><th scope="col">Status</th><th scope="col">Acties</th></tr>
  </thead>
  <tbody>
  <?php foreach ($stops as $s): $label = $s['titel'] ?? '(zonder titel)'; ?>
    <tr>
      <td><?= e(format_time((float) $s['tijd_sec'])) ?></td>
      <td><?= e($label) ?></td>
      <td><?= e(strtoupper((string) $s['talen'])) ?></td>
      <td><?= $s['n_afb'] ? (int) $s['n_afb'] . ' afb.' : '' ?><?= $s['n_afb'] && $s['geluid_media_id'] ? ', ' : '' ?><?= $s['geluid_media_id'] ? 'geluid' : '' ?><?= !$s['n_afb'] && !$s['geluid_media_id'] ? '–' : '' ?></td>
      <td><?= $s['actief'] ? '<span class="tag tag--ok">Gepubliceerd</span>' : '<span class="tag">Concept</span>' ?></td>
      <td class="row-actions">
        <a class="btn btn--small" href="<?= e($self . '?actie=bewerk&id=' . (int) $s['id']) ?>">Bewerken<span class="visually-hidden"> <?= e($label) ?></span></a>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <button class="btn btn--small" name="actie" value="publiceer" type="submit"><?= $s['actief'] ? 'Naar concept' : 'Publiceren' ?><span class="visually-hidden"> <?= e($label) ?></span></button>
        </form>
        <form method="post" data-confirm="Weet je zeker dat je de stop &quot;<?= e($label) ?>&quot; wilt verwijderen? Dit kan niet ongedaan worden gemaakt.">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <button class="btn btn--small btn--danger" name="actie" value="verwijder" type="submit">Verwijderen<span class="visually-hidden"> <?= e($label) ?></span></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php cms_footer();
