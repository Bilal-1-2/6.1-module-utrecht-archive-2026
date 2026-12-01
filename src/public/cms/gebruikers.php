<?php
/**
 * Gebruikersbeheer – alleen voor beheerders (F14).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

$user = require_login('beheerder');
$self = url('cms/gebruikers.php');
$errors = [];
$new = ['naam' => '', 'email' => '', 'rol' => 'redacteur'];
const ROLLEN = ['redacteur' => 'Redacteur (beheert inhoud)', 'beheerder' => 'Beheerder (beheert ook gebruikers)'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $actie = post_str('actie', 20);
    $id = post_int('id');
    $target = $id !== null ? q('SELECT * FROM gebruikers WHERE id = ?', [$id])->fetch() : false;
    $isSelf = $target && (int) $target['id'] === $user['id'];

    if ($actie === 'toevoegen') {
        $new['naam']  = post_str('naam', 100);
        $new['email'] = mb_strtolower(post_str('email', 190));
        $new['rol']   = post_str('rol', 20);
        $pw = (string) ($_POST['wachtwoord'] ?? '');
        if ($new['naam'] === '') { $errors['naam'] = 'Vul een naam in.'; }
        if (!filter_var($new['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Vul een geldig e-mailadres in.'; }
        elseif (q('SELECT 1 FROM gebruikers WHERE email = ?', [$new['email']])->fetchColumn()) { $errors['email'] = 'Er bestaat al een account met dit e-mailadres.'; }
        if (!isset(ROLLEN[$new['rol']])) { $errors['rol'] = 'Kies een rol.'; }
        if (mb_strlen($pw) < PASSWORD_MIN_LENGTH) { $errors['wachtwoord'] = 'Het wachtwoord moet minimaal ' . PASSWORD_MIN_LENGTH . ' tekens lang zijn.'; }
        if (!$errors) {
            q('INSERT INTO gebruikers (naam, email, wachtwoord_hash, rol) VALUES (?, ?, ?, ?)',
                [$new['naam'], $new['email'], password_hash($pw, PASSWORD_DEFAULT), $new['rol']]);
            flash('Het account voor ' . $new['naam'] . ' is aangemaakt. Geef het wachtwoord op een veilige manier door.');
            redirect($self);
        }
    } elseif ($target && $actie === 'rol') {
        $rol = post_str('rol', 20);
        if ($isSelf) {
            flash('Je kunt je eigen rol niet wijzigen.', 'fout');
        } elseif (isset(ROLLEN[$rol])) {
            q('UPDATE gebruikers SET rol = ? WHERE id = ?', [$rol, $id]);
            flash('De rol van ' . $target['naam'] . ' is gewijzigd.');
        }
        redirect($self);
    } elseif ($target && $actie === 'aanuit') {
        if ($isSelf) {
            flash('Je kunt je eigen account niet blokkeren.', 'fout');
        } else {
            q('UPDATE gebruikers SET actief = 1 - actief WHERE id = ?', [$id]);
            flash($target['naam'] . ($target['actief'] ? ' is geblokkeerd en kan niet meer inloggen.' : ' kan weer inloggen.'));
        }
        redirect($self);
    } elseif ($target && $actie === 'wachtwoord') {
        $pw = (string) ($_POST['wachtwoord'] ?? '');
        if (mb_strlen($pw) < PASSWORD_MIN_LENGTH) {
            flash('Het nieuwe wachtwoord moet minimaal ' . PASSWORD_MIN_LENGTH . ' tekens lang zijn.', 'fout');
        } else {
            q('UPDATE gebruikers SET wachtwoord_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            flash('Het wachtwoord van ' . $target['naam'] . ' is gewijzigd.');
        }
        redirect($self);
    }
}

$users = q('SELECT id, naam, email, rol, actief, laatste_login FROM gebruikers ORDER BY naam')->fetchAll();

cms_header('Gebruikers', 'gebruikers', $user);
form_errors($errors);
?>
<p class="lead">Redacteurs beheren de inhoud. Beheerders kunnen daarnaast accounts aanmaken, blokkeren en wachtwoorden wijzigen.</p>

<table class="table">
  <thead><tr><th scope="col">Naam</th><th scope="col">E-mail</th><th scope="col">Rol</th><th scope="col">Laatst ingelogd</th><th scope="col">Status</th><th scope="col">Nieuw wachtwoord</th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): $uid = (int) $u['id']; $self_ = $uid === $user['id']; ?>
    <tr>
      <td><?= e($u['naam']) ?><?= $self_ ? ' <span class="muted">(jij)</span>' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td>
        <?php if ($self_): ?>
          <?= e(ucfirst($u['rol'])) ?>
        <?php else: ?>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="actie" value="rol">
            <input type="hidden" name="id" value="<?= $uid ?>">
            <label class="visually-hidden" for="rol_<?= $uid ?>">Rol van <?= e($u['naam']) ?></label>
            <select id="rol_<?= $uid ?>" name="rol">
              <?php foreach (array_keys(ROLLEN) as $r): ?>
                <option value="<?= e($r) ?>"<?= $u['rol'] === $r ? ' selected' : '' ?>><?= e(ucfirst($r)) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn--small" type="submit">Opslaan<span class="visually-hidden"> rol <?= e($u['naam']) ?></span></button>
          </form>
        <?php endif; ?>
      </td>
      <td><?= $u['laatste_login'] ? e(date('d-m-Y H:i', strtotime($u['laatste_login']))) : '<span class="muted">nooit</span>' ?></td>
      <td>
        <?= $u['actief'] ? '<span class="tag tag--ok">Actief</span>' : '<span class="tag tag--fout">Geblokkeerd</span>' ?>
        <?php if (!$self_): ?>
          <form method="post" class="inline-form"<?= $u['actief'] ? ' data-confirm="Weet je zeker dat je ' . e($u['naam']) . ' wilt blokkeren?"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="actie" value="aanuit">
            <input type="hidden" name="id" value="<?= $uid ?>">
            <button class="btn btn--small<?= $u['actief'] ? ' btn--danger' : '' ?>" type="submit"><?= $u['actief'] ? 'Blokkeren' : 'Deblokkeren' ?><span class="visually-hidden"> <?= e($u['naam']) ?></span></button>
          </form>
        <?php endif; ?>
      </td>
      <td>
        <form method="post" class="inline-form">
          <?= csrf_field() ?>
          <input type="hidden" name="actie" value="wachtwoord">
          <input type="hidden" name="id" value="<?= $uid ?>">
          <label class="visually-hidden" for="pw_<?= $uid ?>">Nieuw wachtwoord voor <?= e($u['naam']) ?></label>
          <input id="pw_<?= $uid ?>" name="wachtwoord" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN_LENGTH ?>" class="input--short">
          <button class="btn btn--small" type="submit">Wijzigen<span class="visually-hidden"> wachtwoord <?= e($u['naam']) ?></span></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h2>Account toevoegen</h2>
<form method="post" class="form card" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="actie" value="toevoegen">
  <div class="grid-2">
    <div class="field">
      <label for="naam">Naam</label>
      <input id="naam" name="naam" type="text" maxlength="100" autocomplete="off" value="<?= e($new['naam']) ?>"<?= isset($errors['naam']) ? ' aria-invalid="true"' : '' ?>>
    </div>
    <div class="field">
      <label for="email">E-mailadres</label>
      <input id="email" name="email" type="email" maxlength="190" autocomplete="off" value="<?= e($new['email']) ?>"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
    </div>
    <div class="field">
      <label for="rol">Rol</label>
      <select id="rol" name="rol">
        <?php foreach (ROLLEN as $r => $label): ?>
          <option value="<?= e($r) ?>"<?= $new['rol'] === $r ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="wachtwoord">Tijdelijk wachtwoord</label>
      <p class="hint" id="pw-hint">Minimaal <?= PASSWORD_MIN_LENGTH ?> tekens.</p>
      <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="new-password" aria-describedby="pw-hint"<?= isset($errors['wachtwoord']) ? ' aria-invalid="true"' : '' ?>>
    </div>
  </div>
  <button class="btn btn--primary" type="submit">Account aanmaken</button>
</form>
<?php cms_footer();
