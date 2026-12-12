<?php
declare(strict_types = 1);

// public/inscription.php (étape 3) : créer un compte.

require __DIR__.'/../inc/config.php';

// --------------------------------------------------

// Les valeurs du formulaire à réafficher en cas d'erreur
$saisie = ['prenom' => '', 'email' => ''];

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Vérification du jeton
  verifierCsrf();

  // Lecture des informations saisies
  $saisie = [
      'prenom' => trim($_POST['prenom'] ?? ''),
      'email' => trim($_POST['email'] ?? ''),
  ];
  $mdp = $_POST['mdp'] ?? '';
  $confirmation = $_POST['confirmation'] ?? '';

  // Vérification des informations saisies
  if ($saisie['prenom'] === '' || mb_strlen($saisie['prenom']) > 60) { $erreurs['prenom'] = 'Indiquez votre prénom (60 caractères au plus)'; }
  if (filter_var($saisie['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($saisie['email']) > 180) { $erreurs['email'] = 'Adresse e-mail invalide'; }
  if (mb_strlen($mdp) < 12) { $erreurs['mdp'] = 'Au moins 12 caractères'; }
  elseif (strlen($mdp) > 72) { $erreurs['mdp'] = 'Trop long : 72 octets au plus'; }
  elseif ($confirmation !== $mdp) { $erreurs['confirmation'] = 'Les deux mots de passe sont différents'; }

  // Vérification qu'aucun membre existant utilise la même adresse email
  if (!isset($erreurs['email'])) {
    $requete = $pdo->prepare('SELECT id FROM membre WHERE email = :email');
    $requete->execute(['email' => $saisie['email']]);
    if ($requete->fetch() !== false) { $erreurs['email'] = 'Cette adresse a déjà un compte'; }
  }

  // S'il n'y a pas d'erreur
  if ($erreurs === []) {
    // Hachage du mot de passe
    $hachage = password_hash($mdp, PASSWORD_DEFAULT);

    // Enregistrement du nouveau membre dans la base de données
    $requete = $pdo->prepare('INSERT INTO membre (prenom, email, mot_de_passe) VALUES (:prenom, :email, :mdp)');
    $requete->execute(['prenom' => $saisie['prenom'], 'email' => $saisie['email'], 'mdp' => $hachage]);

    // Message flash pour confimer l'inscription
    $_SESSION['flash'] = 'Compte créé : vous pouvez vous connecter';
    header('Location: /connexion.php');
    exit;
  }

  // S'il y a au moins un erreur => Renvoi d'une erreur 422 qui refuse la saisie du formulaire
  http_response_code(422);
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Créer un compte</title>
  <link rel="stylesheet" href="/style.css">
</head>

<body>
  <h1>Campus · créer un compte</h1>

  <form method="post" class="formulaire">
    <!-- Jeton de sécurité -->
    <?= champCsrf() ?>

    <!-- Prénom -->
    <label for="prenom">Prénom</label>
    <input id="prenom" name="prenom" value="<?= e($saisie['prenom']) ?>" autocomplete="given-name">
    <?php if (isset($erreurs['prenom'])): ?><p class="erreur"><?= e($erreurs['prenom']) ?></p><?php endif; ?>

    <!-- Adresse email -->
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="<?= e($saisie['email']) ?>" autocomplete="email">
    <?php if (isset($erreurs['email'])): ?><p class="erreur"><?= e($erreurs['email']) ?></p><?php endif; ?>

    <!-- Mot de passe -->
    <label for="mdp">Mot de passe (12 caractères au moins)</label>
    <input type="password" id="mdp" name="mdp" autocomplete="new-password">
    <?php if (isset($erreurs['mdp'])): ?><p class="erreur"><?= e($erreurs['mdp']) ?></p><?php endif; ?>

    <!-- Confirmation du Mot de passe -->
    <label for="confirmation">Le même mot de passe, une seconde fois</label>
    <input type="password" id="confirmation" name="confirmation" autocomplete="new-password">
    <?php if (isset($erreurs['confirmation'])): ?><p class="erreur"><?= e($erreurs['confirmation']) ?></p><?php endif; ?>

    <!-- Envoi -->
    <button>Créer mon compte</button>
  </form>

  <p>Déjà membre ? <a href="/connexion.php">Se connecter</a></p>
</body>

</html>