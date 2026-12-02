<?php
/**
 * Gedeelde opbouw van alle CMS-pagina's: sessie/rol-controle, kop met zijmenu, meldingen en voet.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/upload.php';

const CMS_MENU = [
    'index'      => ['Dashboard',        null],
    'stops'      => ['Stops',            null],
    'media'      => ['Video en media',   null],
    'teksten'    => ['Teksten',          null],
    'talen'      => ['Talen',            null],
    'gebruikers' => ['Gebruikers',       'beheerder'],
];

/** De actieve video (één video is de basis van de applicatie). */
function active_video(): ?array
{
    return q(
        'SELECT v.*, m.bestandsnaam AS bestand, p.bestandsnaam AS poster
         FROM videos v
         LEFT JOIN media m ON m.id = v.media_id
         LEFT JOIN media p ON p.id = v.poster_media_id
         WHERE v.actief = 1 ORDER BY v.id DESC LIMIT 1'
    )->fetch() ?: null;
}

function cms_head(string $title, bool $bare = false): void
{
    ?><!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> – CMS Oudegracht</title>
  <link rel="stylesheet" href="<?= e(url('cms/assets/cms.css')) ?>">
  <script src="<?= e(url('cms/assets/cms.js')) ?>" defer></script>
</head>
<body class="<?= $bare ? 'cms cms--bare' : 'cms' ?>">
<?php
}

function cms_flashes(): void
{
    foreach (take_flashes() as $f) {
        $type = $f['type'] === 'fout' ? 'fout' : 'succes';
        $role = $type === 'fout' ? 'alert' : 'status';
        echo '<p class="melding melding--' . $type . '" role="' . $role . '">'
            . '<strong>' . ($type === 'fout' ? 'Let op: ' : 'Gelukt: ') . '</strong>' . e($f['tekst']) . '</p>';
    }
}

function cms_header(string $title, string $active, array $user): void
{
    cms_head($title);
    ?>
  <a class="skip-link" href="#inhoud">Naar de inhoud</a>
  <div class="layout">
    <aside class="sidebar">
      <div class="brand">
        <span class="brand__logo" role="img" aria-label="Het Utrechts Archief"><span class="wm wm--sl" aria-hidden="true">Het</span><span class="wm" aria-hidden="true">Utrechts</span><span class="wm wm--sl" aria-hidden="true">Archief</span><span class="wm wm--rule" aria-hidden="true"></span><span class="wm wm--rule" aria-hidden="true"></span></span>
        <span class="brand__app">CMS Oudegracht</span>
      </div>
      <nav aria-label="CMS-menu">
        <ul class="menu">
          <?php foreach (CMS_MENU as $key => [$label, $role]):
              if ($role !== null && $user['rol'] !== $role) { continue; } ?>
            <li><a href="<?= e(url('cms/' . $key . '.php')) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <div class="sidebar__foot">
        <a class="btn btn--ghost btn--block" href="<?= e(url('')) ?>" target="_blank" rel="noopener">Bekijk de applicatie<span class="visually-hidden"> (opent in nieuw tabblad)</span></a>
        <p class="who">Ingelogd als <strong><?= e($user['naam']) ?></strong><br><span><?= e($user['rol']) ?></span></p>
        <form method="post" action="<?= e(url('cms/logout.php')) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--block" type="submit">Uitloggen</button>
        </form>
      </div>
    </aside>
    <main class="main" id="inhoud" tabindex="-1">
      <h1><?= e($title) ?></h1>
      <?php cms_flashes(); ?>
<?php
}

function cms_footer(): void
{
    ?>
    </main>
  </div>
</body>
</html>
<?php
}

/** Toont een lijst met veldfouten bovenaan een formulier (met links naar de velden). */
function form_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="melding melding--fout" role="alert" tabindex="-1" data-autofocus><strong>Controleer het formulier:</strong><ul>';
    foreach ($errors as $field => $msg) {
        echo '<li>' . (is_string($field) ? '<a href="#' . e($field) . '">' . e($msg) . '</a>' : e($msg)) . '</li>';
    }
    echo '</ul></div>';
}

/** <select> met media van één type. */
function media_select(string $name, string $type, ?int $selected, string $emptyLabel = '— geen —'): string
{
    $rows = q('SELECT id, originele_naam, omschrijving FROM media WHERE type = ? ORDER BY geupload_op DESC', [$type])->fetchAll();
    $html = '<select id="' . e($name) . '" name="' . e($name) . '"><option value="">' . e($emptyLabel) . '</option>';
    foreach ($rows as $r) {
        $label = $r['originele_naam'] . ($r['omschrijving'] !== '' ? ' – ' . mb_strimwidth($r['omschrijving'], 0, 50, '…') : '');
        $html .= '<option value="' . (int) $r['id'] . '"' . ((int) $r['id'] === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html . '</select>';
}

/** Controleert of een media-id bestaat en van het verwachte type is. */
function media_exists(?int $id, string $type): bool
{
    return $id !== null && (bool) q('SELECT 1 FROM media WHERE id = ? AND type = ?', [$id, $type])->fetchColumn();
}

/** Aantal afbeeldingsvakken per stop in het CMS. */
const GALERIJ_VAKKEN = 4;

/** Alt-tekst van een afbeelding in een taal (terugval: media.omschrijving). '' als er niets is ingevuld. */
function media_alt(int $mediaId, int $taalId): string
{
    $alt = q(
        'SELECT COALESCE(NULLIF(mv.alt_tekst, \'\'), m.omschrijving, \'\')
         FROM media m LEFT JOIN media_vertalingen mv ON mv.media_id = m.id AND mv.taal_id = ?
         WHERE m.id = ?',
        [$taalId, $mediaId]
    )->fetchColumn();
    return trim((string) $alt);
}
