<?php
/**
 * Video, ondertitels en mediabibliotheek beheren (F13).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

$user  = require_login();
$self  = url('cms/media.php');
$langs = languages(false);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actie = post_str('actie', 30);
    $video = active_video();

    if ($actie === 'video') {
        $titel = post_str('titel', 255);
        $duur  = parse_time(post_str('duur', 20));
        $mediaId  = post_int('media_id');
        $posterId = post_int('poster_media_id');

        if ($titel === '') { $errors['titel'] = 'Vul een titel voor de video in.'; }
        if ($duur === null) { $errors['duur'] = 'Vul de duur in als minuten:seconden, bijvoorbeeld 4:00.'; }

        $up = handle_upload('video_upload', 'video', $titel);
        if (isset($up['fout'])) { $errors['video_upload'] = 'Video: ' . $up['fout']; }
        elseif (isset($up['id'])) { $mediaId = $up['id']; }
        $up = handle_upload('poster_upload', 'afbeelding', 'Stilstaand beeld van de video ' . $titel);
        if (isset($up['fout'])) { $errors['poster_upload'] = 'Posterafbeelding: ' . $up['fout']; }
        elseif (isset($up['id'])) { $posterId = $up['id']; }

        if ($mediaId !== null && !media_exists($mediaId, 'video')) { $errors['media_id'] = 'Kies een bestaand videobestand.'; }
        if ($posterId !== null && !media_exists($posterId, 'afbeelding')) { $errors['poster_media_id'] = 'Kies een bestaande afbeelding.'; }

        if (!$errors) {
            if ($video) {
                q('UPDATE videos SET titel = ?, media_id = ?, poster_media_id = ?, duur_sec = ? WHERE id = ?',
                    [$titel, $mediaId, $posterId, $duur, $video['id']]);
            } else {
                q('INSERT INTO videos (titel, media_id, poster_media_id, duur_sec, actief) VALUES (?, ?, ?, ?, 1)',
                    [$titel, $mediaId, $posterId, $duur]);
            }
            $late = $video ? (int) q('SELECT COUNT(*) FROM stops WHERE video_id = ? AND tijd_sec > ?', [$video['id'], $duur])->fetchColumn() : 0;
            flash('De video-instellingen zijn opgeslagen.' . ($late ? " Let op: {$late} stop(s) liggen na het einde van de video." : ''));
            redirect($self);
        }
    }

    if ($actie === 'ondertitel' && $video) {
        $taalId = post_int('taal_id');
        $taal = $taalId !== null ? q('SELECT id, naam FROM talen WHERE id = ?', [$taalId])->fetch() : false;
        if (!$taal) {
            flash('Onbekende taal.', 'fout');
            redirect($self);
        }
        if (isset($_POST['verwijder'])) {
            q('DELETE FROM ondertitels WHERE video_id = ? AND taal_id = ?', [$video['id'], $taalId]);
            flash('De ondertitels (' . $taal['naam'] . ') zijn losgekoppeld. Het bestand staat nog in de mediabibliotheek.');
            redirect($self);
        }
        $up = handle_upload('vtt_' . $taalId, 'ondertitel', 'Ondertitels ' . $taal['naam']);
        if ($up === null) {
            flash('Kies eerst een WebVTT-bestand (.vtt).', 'fout');
        } elseif (isset($up['fout'])) {
            flash($up['fout'], 'fout');
        } else {
            q('INSERT INTO ondertitels (video_id, taal_id, media_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE media_id = VALUES(media_id)',
                [$video['id'], $taalId, $up['id']]);
            flash('De ondertitels (' . $taal['naam'] . ') zijn opgeslagen.');
        }
        redirect($self);
    }

    if ($actie === 'upload') {
        $omschrijving = post_str('omschrijving', 255);
        $file = $_FILES['bestand'] ?? null;
        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ((UPLOAD_RULES[$ext][0] ?? '') === 'afbeelding' && $omschrijving === '') {
            $errors['omschrijving'] = 'Vul bij een afbeelding een omschrijving (alt-tekst) in.';
        } else {
            $up = handle_upload('bestand', null, $omschrijving);
            if ($up === null) { $errors['bestand'] = 'Kies een bestand om te uploaden.'; }
            elseif (isset($up['fout'])) { $errors['bestand'] = $up['fout']; }
            else {
                $def = default_language();
                if ($def && (UPLOAD_RULES[$ext][0] ?? '') === 'afbeelding') {
                    q('INSERT INTO media_vertalingen (media_id, taal_id, alt_tekst) VALUES (?, ?, ?)', [$up['id'], $def['id'], $omschrijving]);
                }
                flash('Het bestand is geüpload.');
                redirect($self);
            }
        }
    }

    if ($actie === 'omschrijving') {
        $id = post_int('id');
        $m = $id !== null ? q('SELECT id, type FROM media WHERE id = ?', [$id])->fetch() : false;
        if ($m && $m['type'] === 'afbeelding') {
            $bron = post_str('bron', 500);
            if ($bron !== '' && !preg_match('#^https?://#i', $bron)) {
                flash('De bron moet een link zijn die begint met https://.', 'fout');
                redirect($self . '#bibliotheek');
            }
            $def = default_language();
            foreach ($langs as $l) {
                $alt = post_str('alt_' . (int) $l['id'], 255);
                q('INSERT INTO media_vertalingen (media_id, taal_id, alt_tekst) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE alt_tekst = VALUES(alt_tekst)',
                    [$id, $l['id'], $alt]);
                if ($def && (int) $l['id'] === (int) $def['id'] && $alt !== '') {
                    q('UPDATE media SET omschrijving = ? WHERE id = ?', [$alt, $id]);
                }
            }
            q('UPDATE media SET bron = ? WHERE id = ?', [$bron, $id]);
            flash('De alt-teksten en bron zijn opgeslagen.');
        } elseif ($m) {
            q('UPDATE media SET omschrijving = ? WHERE id = ?', [post_str('omschrijving', 255), $id]);
            flash('De omschrijving is opgeslagen.');
        }
        redirect($self . '#bibliotheek');
    }

    if ($actie === 'verwijder') {
        $id = post_int('id');
        $m = $id !== null ? q('SELECT * FROM media WHERE id = ?', [$id])->fetch() : false;
        if ($m) {
            try {
                q('DELETE FROM media WHERE id = ?', [$id]);
                delete_media_file($m['bestandsnaam']);
                flash('"' . $m['originele_naam'] . '" is verwijderd.');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') { throw $ex; }
                flash('"' . $m['originele_naam'] . '" wordt nog gebruikt (door de video, een stop of ondertitels). Ontkoppel het bestand eerst.', 'fout');
            }
        }
        redirect($self . '#bibliotheek');
    }
}

$video = active_video();
$subs = [];
if ($video) {
    foreach (q('SELECT o.taal_id, m.originele_naam FROM ondertitels o JOIN media m ON m.id = o.media_id WHERE o.video_id = ?', [$video['id']])->fetchAll() as $r) {
        $subs[(int) $r['taal_id']] = $r['originele_naam'];
    }
}
$library = q('SELECT * FROM media ORDER BY FIELD(type, \'video\', \'ondertitel\', \'afbeelding\', \'audio\'), bestandsnaam')->fetchAll();
// Alt-teksten per afbeelding en taal
$alts = [];
foreach (q('SELECT media_id, taal_id, alt_tekst FROM media_vertalingen')->fetchAll() as $r) {
    $alts[(int) $r['media_id']][(int) $r['taal_id']] = $r['alt_tekst'];
}
$maxUpload = php_upload_limit();
$typeLabels = ['video' => 'Video', 'afbeelding' => 'Afbeelding', 'audio' => 'Geluid', 'ondertitel' => 'Ondertitels'];

cms_header('Video en media', 'media', $user);
form_errors($errors);
?>
<?php if ($maxUpload > 0 && $maxUpload < 600 * 1024 * 1024): ?>
  <p class="melding melding--let-op"><strong>Uploadlimiet van de server: </strong><?= e(format_bytes($maxUpload)) ?> per keer.
    Grotere bestanden (zoals de video) worden door de server geweigerd. Vraag de beheerder van de server om
    <code>upload_max_filesize</code> en <code>post_max_size</code> te verhogen, of plaats de video via de README-instructies.</p>
<?php endif; ?>

<section aria-labelledby="h-video">
  <h2 id="h-video">De video</h2>
  <form method="post" enctype="multipart/form-data" class="form form--wide card" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="actie" value="video">
    <div class="grid-2">
      <div>
        <?php if ($video && $video['bestand']): ?>
          <video class="preview-video" id="video-preview" src="<?= e(media_url($video['bestand'])) ?>"<?= $video['poster'] ? ' poster="' . e(media_url($video['poster'])) . '"' : '' ?> controls preload="metadata" muted data-duration-target="#duur"></video>
        <?php else: ?>
          <div class="placeholder">Nog geen video gekoppeld. De applicatie toont een melding in plaats van de film.</div>
        <?php endif; ?>
      </div>
      <div>
        <div class="field">
          <label for="titel">Titel</label>
          <input id="titel" name="titel" type="text" maxlength="255" required value="<?= e($video['titel'] ?? 'De Oudegracht') ?>">
        </div>
        <div class="field">
          <label for="media_id">Videobestand</label>
          <?= media_select('media_id', 'video', isset($video['media_id']) ? (int) $video['media_id'] : null, '— geen video —') ?>
        </div>
        <div class="field">
          <label for="video_upload">Of upload een nieuwe video</label>
          <p class="hint" id="vid-hint">MP4 (H.264), bij voorkeur 1920×1080.</p>
          <input id="video_upload" name="video_upload" type="file" accept=".mp4,video/mp4" aria-describedby="vid-hint" data-duration-target="#duur">
        </div>
        <div class="field">
          <label for="poster_media_id">Posterafbeelding (getoond tijdens het laden)</label>
          <?= media_select('poster_media_id', 'afbeelding', isset($video['poster_media_id']) ? (int) $video['poster_media_id'] : null) ?>
        </div>
        <div class="field">
          <label for="poster_upload">Of upload een posterafbeelding</label>
          <input id="poster_upload" name="poster_upload" type="file" accept=".jpg,.jpeg,.png,.webp">
        </div>
        <div class="field">
          <label for="duur">Duur (minuten:seconden)</label>
          <p class="hint" id="duur-hint">Wordt automatisch ingevuld als je een video kiest of uploadt.</p>
          <input id="duur" name="duur" type="text" inputmode="decimal" required value="<?= e(format_time((float) ($video['duur_sec'] ?? 240))) ?>" aria-describedby="duur-hint">
        </div>
        <button class="btn btn--primary" type="submit">Video-instellingen opslaan</button>
      </div>
    </div>
  </form>
</section>

<?php if ($video): ?>
<section aria-labelledby="h-subs">
  <h2 id="h-subs">Ondertitels</h2>
  <p>Ondertitels zijn nodig voor bezoekers die de video niet kunnen horen. Upload per taal een WebVTT-bestand (<code>.vtt</code>).</p>
  <table class="table">
    <thead><tr><th scope="col">Taal</th><th scope="col">Huidig bestand</th><th scope="col">Nieuw bestand</th></tr></thead>
    <tbody>
    <?php foreach ($langs as $l): $lid = (int) $l['id']; ?>
      <tr>
        <td><?= e($l['naam']) ?></td>
        <td><?= isset($subs[$lid]) ? e($subs[$lid]) : '<span class="muted">geen</span>' ?></td>
        <td>
          <form method="post" enctype="multipart/form-data" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="actie" value="ondertitel">
            <input type="hidden" name="taal_id" value="<?= $lid ?>">
            <label class="visually-hidden" for="vtt_<?= $lid ?>">Ondertitelbestand <?= e($l['naam']) ?></label>
            <input id="vtt_<?= $lid ?>" name="vtt_<?= $lid ?>" type="file" accept=".vtt,text/vtt">
            <button class="btn btn--small" type="submit">Uploaden<span class="visually-hidden"> (<?= e($l['naam']) ?>)</span></button>
            <?php if (isset($subs[$lid])): ?>
              <button class="btn btn--small btn--danger" type="submit" name="verwijder" value="1" formnovalidate>Loskoppelen<span class="visually-hidden"> (<?= e($l['naam']) ?>)</span></button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<section aria-labelledby="h-lib" id="bibliotheek">
  <h2 id="h-lib">Mediabibliotheek</h2>
  <form method="post" enctype="multipart/form-data" class="form form--wide card" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="actie" value="upload">
    <div class="grid-2">
      <div class="field">
        <label for="bestand">Bestand</label>
        <p class="hint" id="bestand-hint">Toegestaan: <?= e(implode(', ', array_keys(UPLOAD_RULES))) ?>.</p>
        <input id="bestand" name="bestand" type="file" required aria-describedby="bestand-hint"<?= isset($errors['bestand']) ? ' aria-invalid="true"' : '' ?>>
      </div>
      <div class="field">
        <label for="omschrijving">Omschrijving / alt-tekst</label>
        <p class="hint" id="omschr-hint">Verplicht bij afbeeldingen: beschrijf wat er te zien is.</p>
        <input id="omschrijving" name="omschrijving" type="text" maxlength="255" aria-describedby="omschr-hint" value="<?= e(post_str('omschrijving', 255)) ?>"<?= isset($errors['omschrijving']) ? ' aria-invalid="true"' : '' ?>>
      </div>
    </div>
    <button class="btn btn--primary" type="submit">Uploaden</button>
  </form>

  <?php if (!$library): ?>
    <p>De mediabibliotheek is nog leeg.</p>
  <?php else: ?>
  <table class="table table--media">
    <thead><tr><th scope="col">Voorbeeld</th><th scope="col">Bestand</th><th scope="col">Type</th><th scope="col">Grootte</th><th scope="col">Alt-teksten en bron</th><th scope="col">Verwijderen</th></tr></thead>
    <tbody>
    <?php foreach ($library as $m): $src = media_url($m['bestandsnaam']); ?>
      <tr>
        <td class="thumb">
          <?php if ($m['type'] === 'afbeelding'): ?><img src="<?= e($src) ?>" alt="" loading="lazy">
          <?php elseif ($m['type'] === 'audio'): ?><audio src="<?= e($src) ?>" controls preload="none"></audio>
          <?php elseif ($m['type'] === 'video'): ?><video src="<?= e($src) ?>" preload="none" controls muted></video>
          <?php else: ?><a href="<?= e($src) ?>">Bekijk .vtt</a><?php endif; ?>
        </td>
        <td><?= e($m['originele_naam']) ?><br><span class="muted"><?= e(date('d-m-Y', strtotime($m['geupload_op']))) ?></span></td>
        <td><?= e($typeLabels[$m['type']] ?? $m['type']) ?></td>
        <td><?= e(format_bytes((int) $m['grootte'])) ?></td>
        <td>
          <form method="post" class="media-meta">
            <?= csrf_field() ?>
            <input type="hidden" name="actie" value="omschrijving">
            <?php $mid = (int) $m['id']; ?>
            <input type="hidden" name="id" value="<?= $mid ?>">
            <?php if ($m['type'] === 'afbeelding'): ?>
              <?php foreach ($langs as $l): $lid = (int) $l['id']; ?>
                <label for="alt_<?= $mid ?>_<?= $lid ?>">Alt-tekst <?= e($l['naam']) ?></label>
                <input id="alt_<?= $mid ?>_<?= $lid ?>" name="alt_<?= $lid ?>" type="text" maxlength="255" lang="<?= e($l['code']) ?>" value="<?= e($alts[$mid][$lid] ?? '') ?>">
              <?php endforeach; ?>
              <label for="bron_<?= $mid ?>">Bron (link naar het archief)</label>
              <input id="bron_<?= $mid ?>" name="bron" type="url" maxlength="500" value="<?= e($m['bron']) ?>">
              <?php if ($m['bron'] !== ''): ?><a href="<?= e($m['bron']) ?>" target="_blank" rel="noopener noreferrer" class="small">Bekijk in de collectie<span class="visually-hidden"> (opent in nieuw tabblad)</span></a><?php endif; ?>
            <?php else: ?>
              <label for="omschr_<?= $mid ?>">Omschrijving</label>
              <input id="omschr_<?= $mid ?>" name="omschrijving" type="text" maxlength="255" value="<?= e($m['omschrijving']) ?>">
            <?php endif; ?>
            <button class="btn btn--small" type="submit">Opslaan<span class="visually-hidden"> <?= e($m['originele_naam']) ?></span></button>
          </form>
        </td>
        <td>
          <form method="post" data-confirm="Weet je zeker dat je &quot;<?= e($m['originele_naam']) ?>&quot; wilt verwijderen?">
            <?= csrf_field() ?>
            <input type="hidden" name="actie" value="verwijder">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="btn btn--small btn--danger" type="submit">Verwijderen<span class="visually-hidden"> <?= e($m['originele_naam']) ?></span></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php cms_footer();
