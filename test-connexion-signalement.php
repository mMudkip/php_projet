<?php
declare(strict_types = 1);

require __DIR__.'/inc/config.php';

$nombre = $pdo->query('SELECT COUNT(*) FROM signalement')->fetchColumn();

echo "Connexion réussie à {$env['DB_NAME']} : $nombre signalement(s) dans la table signalement".PHP_EOL;