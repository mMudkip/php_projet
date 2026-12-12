<?php
declare(strict_types = 1);

// inc/config.php : chargé en premier par chaque page (require), il prépare ce qui est commun

require __DIR__.'/outils.php';

// --------------------------------------------------

// Lecture de '.env'
$env = parse_ini_file(dirname(__DIR__).'/.env', false, INI_SCANNER_RAW);

// Affichage d'une erreur dans le cas où le fichier '.env' n'existe pas
if ($env === false) {
  throw new RuntimeException('Fichier ".env" introuvable ou mal écrit : copiez ".env.example" en ".env", puis remplissez-le');
}

// Vérification que les 5 clés existent => Affichage d'une erreur si l'une d'elles est absente
foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $cle) {
  if (!isset($env[$cle])) {
    throw new RuntimeException('La clé'.$cle.'manque dans le fichier ".env"');
  }
}

// Connexion à la base de données MySQL
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'], $env['DB_PORT'], $env['DB_NAME']);
$pdo = new PDO($dsn, $env['DB_USER'], $env['DB_PASS'], [
  // Une erreur SQL arrête le script, avec son message
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  // Chaque ligne lue : ['description' => …, 'lieu' => …]
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);