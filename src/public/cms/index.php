<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

$user = require_login();
$video = active_video();
$default = default_language();

$stats = [
    'gepubliceerd' => (int) q('SELECT COUNT(*) FROM stops WHERE actief = 1')->fetchColumn(),
    'concept'      => (int) q('SELECT COUNT(*) FROM stops WHERE actief = 0')->fetchColumn(),
    'media'        => (int) q('SELECT COUNT(*) FROM media')->fetchColumn(),
    'talen'        => (int) q('SELECT COUNT(*) FROM talen WHERE actief = 1')->fetchColumn(),
];

$stops = q(
    'SELECT s.id, s.tijd_sec, s.actief, s.bijgewerkt_op, sv.titel
     FROM stops s
     LEFT JOIN stop_vertalingen sv ON sv.stop_id = s.id AND sv.taal_id = ?
     ORDER BY s.bijgewerkt_op DESC LIMIT 5',
    [$default['id'] ?? 0]
)->fetchAll();

cms_header('Dashboard', 'index', $user);
?>
<p class="lead">Welkom, <?= e($user['naam']) ?>. Hier beheer je de inhoud van de Oudegracht-applicatie op het digibord.
  Wijzigingen zijn zichtbaar na de volgende automatische reset of als de pagina opnieuw wordt geladen.</p>

<?php if (!$video || !$video['bestand']): ?>
  <p class="melding melding--let-op"><strong>Nog geen video: </strong>de applicatie toont nu een melding in plaats van de film.
    <a href="<?= e(url('cms/media.php')) ?>">Upload of kies de video</a>.</p>
<?php endif; ?>

<ul class="stats">
  <li><a href="<?= e(url('cms/stops.php')) ?>"><span class="stats__num"><?= $stats['gepubliceerd'] ?></span> gepubliceerde stops</a></li>
  <li><a href="<?= e(url('cms/stops.php')) ?>"><span class="stats__num"><?= $stats['concept'] ?></span> concepten</a></li>
  <li><a href="<?= e(url('cms/media.php')) ?>"><span class="stats__num"><?= $stats['media'] ?></span> mediabestanden</a></li>
  <li><a href="<?= e(url('cms/talen.php')) ?>"><span class="stats__num"><?= $stats['talen'] ?></span> actieve talen</a></li>
</ul>

<h2>Snelle acties</h2>
<div class="actions">
  <a class="btn btn--primary" href="<?= e(url('cms/stops.php?actie=nieuw')) ?>">Nieuwe stop</a>
  <a class="btn" href="<?= e(url('cms/media.php')) ?>">Video vervangen</a>
  <a class="btn" href="<?= e(url('cms/teksten.php')) ?>">Teksten wijzigen</a>
  <a class="btn" href="<?= e(url('')) ?>" target="_blank" rel="noopener">Voorbeeld bekijken<span class="visually-hidden"> (opent in nieuw tabblad)</span></a>
</div>

<h2>Laatst gewijzigde stops</h2>
<?php if (!$stops): ?>
  <p>Er zijn nog geen stops. <a href="<?= e(url('cms/stops.php?actie=nieuw')) ?>">Maak de eerste stop aan</a>.</p>
<?php else: ?>
  <table class="table">
    <thead><tr><th scope="col">Tijd</th><th scope="col">Titel</th><th scope="col">Status</th><th scope="col">Gewijzigd</th><th scope="col"><span class="visually-hidden">Actie</span></th></tr></thead>
    <tbody>
    <?php foreach ($stops as $s): ?>
      <tr>
        <td><?= e(format_time((float) $s['tijd_sec'])) ?></td>
        <td><?= e($s['titel'] ?? '(zonder titel)') ?></td>
        <td><?= $s['actief'] ? '<span class="tag tag--ok">Gepubliceerd</span>' : '<span class="tag">Concept</span>' ?></td>
        <td><?= e(date('d-m-Y H:i', strtotime($s['bijgewerkt_op']))) ?></td>
        <td><a href="<?= e(url('cms/stops.php?actie=bewerk&id=' . (int) $s['id'])) ?>">Bewerken<span class="visually-hidden"> <?= e($s['titel'] ?? '') ?></span></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<?php cms_footer();
