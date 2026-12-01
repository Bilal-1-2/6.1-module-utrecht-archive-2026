<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

start_secure_session();
send_security_headers();

if (current_user()) {
    redirect(url('cms/index.php'));
}

$error = '';
$email = '';
try {
    $hasUsers = (int) q('SELECT COUNT(*) FROM gebruikers')->fetchColumn() > 0;
} catch (Throwable $ex) {
    error_log('[cms/login] ' . $ex->getMessage());
    $hasUsers = true;
    $error = 'Het CMS kan op dit moment geen verbinding maken met de database.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    csrf_check();
    $email = mb_strtolower(post_str('email', 190));
    $password = (string) ($_POST['wachtwoord'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Vul je e-mailadres en wachtwoord in.';
    } elseif (login_blocked($email)) {
        $error = 'Te veel mislukte pogingen. Wacht ' . LOGIN_WINDOW_MIN . ' minuten en probeer het opnieuw.';
    } elseif (attempt_login($email, $password)) {
        redirect(url('cms/index.php'));
    } else {
        $error = 'Het e-mailadres of wachtwoord klopt niet.';
    }
}

cms_head('Inloggen', true);
?>
<main class="auth" id="inhoud">
  <p class="auth__brand">Het Utrechts Archief <span aria-hidden="true">/ /</span> CMS Oudegracht</p>
  <h1>Inloggen</h1>
  <?php cms_flashes(); ?>
  <?php if ($error !== ''): ?>
    <p class="melding melding--fout" role="alert"><strong>Let op: </strong><?= e($error) ?></p>
  <?php endif; ?>
  <?php if (!$hasUsers): ?>
    <p class="melding">Er is nog geen account. <a href="<?= e(url('cms/setup.php')) ?>">Maak het eerste beheerdersaccount aan</a>.</p>
  <?php endif; ?>
  <form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">E-mailadres</label>
      <input id="email" name="email" type="email" autocomplete="username" required value="<?= e($email) ?>" autofocus>
    </div>
    <div class="field">
      <label for="wachtwoord">Wachtwoord</label>
      <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn--primary" type="submit">Inloggen</button>
  </form>
  <p class="auth__back"><a href="<?= e(url('')) ?>">Terug naar de applicatie</a></p>
</main>
</body>
</html>
