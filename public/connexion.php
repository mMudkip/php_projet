<?php
declare(strict_types = 1);

// public/connexion.php : le formulaire de connexion et sa vérification

require __DIR__.'/../inc/config.php';
require __DIR__.'/../inc/auth.php';

// --------------------------------------------------

// Si le visiteur est déjà connecté => Redirection vers la page pour faire un signalement
if (membreConnecte() !== null) {
  header('Location: /signaler.php');
  exit;
}

// L'adresse email renseignée est réaffichée en cas d'erreur
$email = '';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Vérification du jeton
  verifierCsrf();

  // Lecture de l'adresse email et du mot de passe
  $email = trim($_POST['email'] ?? '');
  $mdp = $_POST['mdp'] ?? '';

  // Recherche du visiteur de la base de données des membres
  $requete = $pdo->prepare('SELECT id, prenom, mot_de_passe FROM membre WHERE email = :email');
  $requete->execute(['email' => $email]);
  $membre = $requete->fetch();

  // Vérification du mot de passe
  if ($membre !== false && password_verify($mdp, $membre['mot_de_passe'])) {
    connecter($membre);
    // Message flash pour confimer la connexion
    $_SESSION['flash'] = "Bienvenue, {$membre['prenom']} !";
    header('Location: /signaler.php');
    exit;
  }

  // Si les informations saisies sont incorrectes
  $erreur = 'Adresse ou mot de passe incorrect';
  http_response_code(422);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Connexion</title>
  <link rel="stylesheet" href="/style.css">
</head>

<body>
  <h1>Campus · connexion</h1>

  <?php if ($flash !== null): ?><p class="flash"><?= e($flash) ?></p><?php endif; ?>

  <form method="post" class="formulaire">
    <!-- Jeton de sécurité -->
    <?= champCsrf() ?>

    <!-- Adresse email -->
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email">

    <!-- Mot de passe -->
    <label for="mdp">Mot de passe</label>
    <input type="password" id="mdp" name="mdp" autocomplete="current-password">
    <?php if ($erreur !== ''): ?><p class="erreur"><?= e($erreur) ?></p><?php endif; ?>

    <!-- Envoi -->
    <button>Se connecter</button>
  </form>

  <p>Pas encore de compte ? <a href="/inscription.php">Créer un compte</a></p>
</body>

</html>