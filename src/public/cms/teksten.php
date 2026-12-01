<?php
/**
 * Interfaceteksten per taal: start-pop-up, colofon, knoplabels en meldingen (F13).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

$user  = require_login();
$langs = languages(false);
if (!$langs) {
    flash('Voeg eerst een taal toe.', 'fout');
    redirect(url('cms/talen.php'));
}

$code = isset($_GET['taal']) && is_string($_GET['taal']) ? $_GET['taal'] : '';
$taal = null;
foreach ($langs as $l) {
    if ($l['code'] === $code) { $taal = $l; }
}
$taal ??= default_language() ?? $langs[0];
$taalId = (int) $taal['id'];
$self = url('cms/teksten.php?taal=' . rawurlencode($taal['code']));

// Lange teksten krijgen een tekstvak; de rest een invoerveld.
const LANGE_TEKSTEN = ['intro_tekst', 'colofon_tekst', 'reset_melding', 'fout_video'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys(TEKST_SLEUTELS) as $key) {
        $value = post_str('t_' . $key, in_array($key, LANGE_TEKSTEN, true) ? 5000 : 200);
        q('INSERT INTO teksten (taal_id, sleutel, waarde) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE waarde = VALUES(waarde)',
            [$taalId, $key, $value]);
    }
    flash('De teksten (' . $taal['naam'] . ') zijn opgeslagen.');
    redirect($self);
}

$current = [];
foreach (q('SELECT sleutel, waarde FROM teksten WHERE taal_id = ?', [$taalId])->fetchAll() as $r) {
    $current[$r['sleutel']] = $r['waarde'];
}
$def = default_language();
$fallback = [];
if ($def && (int) $def['id'] !== $taalId) {
    foreach (q('SELECT sleutel, waarde FROM teksten WHERE taal_id = ?', [$def['id']])->fetchAll() as $r) {
        $fallback[$r['sleutel']] = $r['waarde'];
    }
}

cms_header('Teksten', 'teksten', $user);
?>
<p class="lead">Hier wijzig je de vaste teksten van de applicatie: de uitleg bij de start, het colofon en de knoppen.
  Een lege regel in een lang tekstvak begint een nieuwe alinea.</p>

<nav class="tabs" aria-label="Kies een taal">
  <?php foreach ($langs as $l): ?>
    <a href="<?= e(url('cms/teksten.php?taal=' . rawurlencode($l['code']))) ?>"<?= (int) $l['id'] === $taalId ? ' aria-current="page"' : '' ?>><?= e($l['naam']) ?></a>
  <?php endforeach; ?>
</nav>

<form method="post" class="form form--wide" lang="<?= e($taal['code']) ?>">
  <?= csrf_field() ?>
  <?php if ($fallback): ?>
    <p class="hint">Laat je een veld leeg, dan toont de applicatie de tekst uit de standaardtaal (<?= e($def['naam']) ?>), die onder het veld staat.</p>
  <?php endif; ?>
  <div class="card">
    <?php foreach (TEKST_SLEUTELS as $key => $label):
        $id = 't_' . $key;
        $long = in_array($key, LANGE_TEKSTEN, true); ?>
      <div class="field">
        <label for="<?= e($id) ?>"><?= e($label) ?></label>
        <?php if (isset($fallback[$key])): ?>
          <p class="hint" id="<?= e($id) ?>-fb" lang="<?= e($def['code']) ?>">Standaardtaal: <?= e(mb_strimwidth($fallback[$key], 0, 140, '…')) ?></p>
        <?php endif; ?>
        <?php if ($long): ?>
          <textarea id="<?= e($id) ?>" name="<?= e($id) ?>" rows="<?= $key === 'colofon_tekst' ? 8 : 4 ?>"<?= isset($fallback[$key]) ? ' aria-describedby="' . e($id) . '-fb"' : '' ?>><?= e($current[$key] ?? '') ?></textarea>
        <?php else: ?>
          <input id="<?= e($id) ?>" name="<?= e($id) ?>" type="text" maxlength="200" value="<?= e($current[$key] ?? '') ?>"<?= isset($fallback[$key]) ? ' aria-describedby="' . e($id) . '-fb"' : '' ?>>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="actions actions--sticky">
    <button class="btn btn--primary" type="submit">Teksten opslaan (<?= e($taal['naam']) ?>)</button>
  </div>
</form>
<?php cms_footer();
