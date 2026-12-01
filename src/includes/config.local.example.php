<?php
// Kopieer naar config.local.php en vul in. config.local.php staat niet in Git.
return [
    'DB_HOST' => 'mysql_db',          // Docker: naam van de MySQL-service
    'DB_PORT' => '3306',
    'DB_NAME' => 'oudegracht',
    'DB_USER' => 'oudegracht_app',
    'DB_PASS' => 'kies-een-sterk-wachtwoord',
    // 'APP_BASE_URL' => '',          // alleen invullen als automatische detectie niet klopt
];
