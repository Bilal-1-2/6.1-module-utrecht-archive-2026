<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/cms.php';

start_secure_session();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('cms/index.php'));
}
csrf_check();
logout_user();
start_secure_session();
flash('Je bent uitgelogd.');
redirect(url('cms/login.php'));
