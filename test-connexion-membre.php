<?php
declare(strict_types = 1);

require __DIR__.'/inc/config.php';

$nombre = $pdo->query('SELECT COUNT(*) FROM membre')->fetchColumn();

echo "Connexion réussie à {$env['DB_NAME']} : $nombre membre(s) dans la table membre".PHP_EOL;
