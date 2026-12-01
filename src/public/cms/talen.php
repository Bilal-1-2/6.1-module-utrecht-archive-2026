<?php
/**
 * Talen beheren: toevoegen, aan/uit zetten, standaardtaal kiezen en volgorde (F8/F13).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

$user = require_login();
$self = url('cms/talen.php');
$errors = [];
$new = ['code' => '', 'naam' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actie = post_str('actie', 20);
    $id = post_int('id');
    $taal = $id !== null ? q('SELECT * FROM talen WHERE id = ?', [$id])->fetch() : false;

    if ($actie === 'toevoegen') {
        $new['code'] = mb_strtolower(post_str('code', 10));
        $new['naam'] = post_str('naam', 50);
        if (!preg_match('/^[a-z]{2,3}(-[a-z]{2})?$/', $new['code'])) {
            $errors['code'] = 'Vul een geldige taalcode in, bijvoorbeeld de, fr of pt-br.';
        } elseif (q('SELECT 1 FROM talen WHERE code = ?', [$new['code']])->fetchColumn()) {
            $errors['code'] = 'Deze taalcode bestaat al.';
        }
        if ($new['naam'] === '') {
            $errors['naam'] = 'Vul de naam van de taal in (in die taal zelf, bijvoorbeeld Deutsch).';
        }
        if (!$errors) {
            $order = (int) q('SELECT COALESCE(MAX(volgorde), 0) + 1 FROM talen')->fetchColumn();
            // Nieuwe taal staat eerst uit, zodat er geen halve vertaling op het digibord komt.
            q('INSERT INTO talen (code, naam, is_standaard, actief, volgorde) VALUES (?, ?, 0, 0, ?)', [$new['code'], $new['naam'], $order]);
            flash('De taal ' . $new['naam'] . ' is toegevoegd en staat nog uit. Vul eerst de teksten en stops in en zet de taal daarna aan.');
            redirect($self);
        }
    } elseif ($taal && $actie === 'aanuit') {
        if ($taal['is_standaard'] && $taal['actief']) {
            flash('De standaardtaal kan niet worden uitgezet. Kies eerst een andere standaardtaal.', 'fout');
        } else {
            q('UPDATE talen SET actief = 1 - actief WHERE id = ?', [$id]);
            flash($taal['naam'] . ($taal['actief'] ? ' staat nu uit.' : ' staat nu aan.'));
        }
        redirect($self);
    } elseif ($taal && $actie === 'standaard') {
        db()->beginTransaction();
        q('UPDATE talen SET is_standaard = 0');
        q('UPDATE talen SET is_standaard = 1, actief = 1 WHERE id = ?', [$id]);
        db()->commit();
        flash($taal['naam'] . ' is nu de standaardtaal. Na een reset start de applicatie in deze taal.');
        redirect($self);
    } elseif ($taal && $actie === 'volgorde') {
        q('UPDATE talen SET naam = ?, volgorde = ? WHERE id = ?', [post_str('naam', 50) ?: $taal['naam'], post_int('volgorde') ?? 0, $id]);
        flash('De taal is bijgewerkt.');
        redirect($self);
    } elseif ($taal && $actie === 'verwijder') {
        if ($taal['is_standaard']) {
            flash('De standaardtaal kan niet worden verwijderd.', 'fout');
        } else {
            try {
                q('DELETE FROM talen WHERE id = ?', [$id]);
                flash('De taal ' . $taal['naam'] . ' en alle teksten in die taal zijn verwijderd.');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') { throw $ex; }
                flash('De taal kan niet worden verwijderd.', 'fout');
            }
        }
        redirect($self);
    }
}

$talen = q(
    'SELECT t.*,
       (SELECT COUNT(*) FROM teksten x WHERE x.taal_id = t.id AND CHAR_LENGTH(x.waarde) > 0) AS n_teksten,
       (SELECT COUNT(*) FROM stop_vertalingen v WHERE v.taal_id = t.id) AS n_stops
     FROM talen t ORDER BY t.volgorde, t.naam'
)->fetchAll();
$nStops = (int) q('SELECT COUNT(*) FROM stops')->fetchColumn();
$nKeys = count(TEKST_SLEUTELS);

cms_header('Talen', 'talen', $user);
form_errors($errors);
?>
<p class="lead">Bezoekers kunnen kiezen uit de talen die aan staan. De standaardtaal wordt gebruikt bij de start en na elke reset.
  Ontbreekt een vertaling, dan toont de applicatie de tekst in de standaardtaal.</p>

<table class="table">
  <thead><tr><th scope="col">Taal</th><th scope="col">Code</th><th scope="col">Vertaald</th><th scope="col">Status</th><th scope="col">Naam en volgorde</th><th scope="col">Acties</th></tr></thead>
  <tbody>
  <?php foreach ($talen as $t): $tid = (int) $t['id']; ?>
    <tr>
      <td><?= e($t['naam']) ?><?= $t['is_standaard'] ? ' <span class="tag tag--ok">Standaard</span>' : '' ?></td>
      <td><code><?= e($t['code']) ?></code></td>
      <td><?= (int) $t['n_teksten'] ?>/<?= $nKeys ?> teksten<br><?= (int) $t['n_stops'] ?>/<?= $nStops ?> stops</td>
      <td><?= $t['actief'] ? '<span class="tag tag--ok">Aan</span>' : '<span class="tag">Uit</span>' ?></td>
      <td>
        <form method="post" class="inline-form">
          <?= csrf_field() ?>
          <input type="hidden" name="actie" value="volgorde">
          <input type="hidden" name="id" value="<?= $tid ?>">
          <label class="visually-hidden" for="naam_<?= $tid ?>">Naam</label>
          <input id="naam_<?= $tid ?>" name="naam" type="text" maxlength="50" value="<?= e($t['naam']) ?>" class="input--short">
          <label class="visually-hidden" for="volg_<?= $tid ?>">Volgorde</label>
          <input id="volg_<?= $tid ?>" name="volgorde" type="number" value="<?= (int) $t['volgorde'] ?>" class="input--num">
          <button class="btn btn--small" type="submit">Opslaan<span class="visually-hidden"> <?= e($t['naam']) ?></span></button>
        </form>
      </td>
      <td class="row-actions">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $tid ?>">
          <button class="btn btn--small" name="actie" value="aanuit" type="submit"<?= $t['is_standaard'] && $t['actief'] ? ' disabled' : '' ?>><?= $t['actief'] ? 'Uitzetten' : 'Aanzetten' ?><span class="visually-hidden"> <?= e($t['naam']) ?></span></button>
        </form>
        <?php if (!$t['is_standaard']): ?>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $tid ?>">
            <button class="btn btn--small" name="actie" value="standaard" type="submit">Maak standaard<span class="visually-hidden"> (<?= e($t['naam']) ?>)</span></button>
          </form>
          <form method="post" data-confirm="Weet je zeker dat je <?= e($t['naam']) ?> wilt verwijderen? Alle teksten en vertalingen van stops in deze taal worden ook verwijderd.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $tid ?>">
            <button class="btn btn--small btn--danger" name="actie" value="verwijder" type="submit">Verwijderen<span class="visually-hidden"> <?= e($t['naam']) ?></span></button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h2>Taal toevoegen</h2>
<form method="post" class="form card" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="actie" value="toevoegen">
  <div class="grid-2">
    <div class="field">
      <label for="code">Taalcode</label>
      <p class="hint" id="code-hint">Twee letters, bijvoorbeeld de of fr.</p>
      <input id="code" name="code" type="text" maxlength="10" value="<?= e($new['code']) ?>" aria-describedby="code-hint"<?= isset($errors['code']) ? ' aria-invalid="true"' : '' ?>>
    </div>
    <div class="field">
      <label for="naam">Naam van de taal</label>
      <p class="hint" id="naam-hint">Zoals bezoekers hem herkennen, bijvoorbeeld Deutsch.</p>
      <input id="naam" name="naam" type="text" maxlength="50" value="<?= e($new['naam']) ?>" aria-describedby="naam-hint"<?= isset($errors['naam']) ? ' aria-invalid="true"' : '' ?>>
    </div>
  </div>
  <button class="btn btn--primary" type="submit">Taal toevoegen</button>
</form>
<?php cms_footer();
