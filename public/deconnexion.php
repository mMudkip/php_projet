<?php
declare(strict_types = 1);

// public/deconnexion.php : déconnecte le membre puis le redirige vers la page de connexion

require __DIR__.'/../inc/outils.php';
require __DIR__.'/../inc/auth.php';

// --------------------------------------------------

// Vérification du jeton
verifierCsrf();

deconnecter();

$_SESSION['flash'] = 'Vous êtes déconnecté';
header('Location: /connexion.php');
exit;