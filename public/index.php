<?php
declare(strict_types = 1);

// public/index.php : aucun affichage, juste une redirection selon si le visiteur est déjà connecté ou non

require __DIR__.'/../inc/outils.php';
require __DIR__.'/../inc/auth.php';

// --------------------------------------------------

// Redirection
header('Location: ' . (membreConnecte() !== null ? '/signaler.php' : '/connexion.php'));
exit;