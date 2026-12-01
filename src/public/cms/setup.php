<?php
/**
 * Eenmalige installatie: maakt het eerste beheerdersaccount aan.
 * Werkt alleen zolang er nog geen enkele gebruiker bestaat.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

start_secure_session();
send_security_headers();

try {
    $hasUsers = (int) q('SELECT COUNT(*) FROM gebruikers')->fetchColumn() > 0;
} catch (Throwable $ex) {
    error_log('[cms/setup] ' . $ex->getMessage());
    http_response_code(503);
    cms_head('Installatie', true);
    echo '<main class="auth"><h1>Database niet bereikbaar</h1><p>Controleer de databasegegevens in <code>src/includes/config.local.php</code> en of <code>schema.sql</code> is geïmporteerd. Zie de README.</p></main></body></html>';
    exit;
}
if ($hasUsers) {
    redirect(url('cms/login.php'));
}

$errors = [];
$naam = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $naam  = post_str('naam', 100);
    $email = mb_strtolower(post_str('email', 190));
    $pw    = (string) ($_POST['wachtwoord'] ?? '');
    $pw2   = (string) ($_POST['wachtwoord2'] ?? '');

    if ($naam === '') { $errors['naam'] = 'Vul je naam in.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'Vul een geldig e-mailadres in.'; }
    if (mb_strlen($pw) < PASSWORD_MIN_LENGTH) { $errors['wachtwoord'] = 'Het wachtwoord moet minimaal ' . PASSWORD_MIN_LENGTH . ' tekens lang zijn.'; }
    elseif ($pw !== $pw2) { $errors['wachtwoord2'] = 'De wachtwoorden zijn niet gelijk.'; }

    if (!$errors) {
        q('INSERT INTO gebruikers (naam, email, wachtwoord_hash, rol) VALUES (?, ?, ?, ?)',
            [$naam, $email, password_hash($pw, PASSWORD_DEFAULT), 'beheerder']);
        flash('Het beheerdersaccount is aangemaakt. Log nu in.');
        redirect(url('cms/login.php'));
    }
}

cms_head('Installatie', true);
?>
<main class="auth" id="inhoud">
  <p class="auth__brand">Het Utrechts Archief <span aria-hidden="true">/ /</span> CMS Oudegracht</p>
  <h1>Eerste beheerder aanmaken</h1>
  <p>Er is nog geen account. Maak het eerste beheerdersaccount aan. Deze pagina werkt daarna niet meer.</p>
  <?php form_errors($errors); ?>
  <form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="naam">Naam</label>
      <input id="naam" name="naam" type="text" autocomplete="name" required value="<?= e($naam) ?>">
    </div>
    <div class="field">
      <label for="email">E-mailadres</label>
      <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>">
    </div>
    <div class="field">
      <label for="wachtwoord">Wachtwoord</label>
      <p class="hint" id="pw-hint">Minimaal <?= PASSWORD_MIN_LENGTH ?> tekens.</p>
      <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="new-password" required aria-describedby="pw-hint">
    </div>
    <div class="field">
      <label for="wachtwoord2">Herhaal wachtwoord</label>
      <input id="wachtwoord2" name="wachtwoord2" type="password" autocomplete="new-password" required>
    </div>
    <button class="btn btn--primary" type="submit">Account aanmaken</button>
  </form>
</main>
</body>
</html>
