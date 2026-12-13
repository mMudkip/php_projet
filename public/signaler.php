<?php
declare(strict_types = 1);

require __DIR__.'/../inc/config.php';
require __DIR__.'/../inc/auth.php';
require __DIR__.'/../inc/image.php';
require __DIR__.'/../inc/mail.php';

// --------------------------------------------------

// Liste des Lieux acceptés
const LIEUX = ['Bâtiment A', 'Bâtiment B', 'Bâtiment C', 'Bibliothèque', 'Cafétéria', 'Parking'];
// Liste des Catégories acceptées
const CATEGORIES = ['Électricité', 'Plomberie', 'Mobilier', 'Informatique', 'Autre'];

// --------------------------------------------------

// Forcer la connexion pour pouvoir faire un signalement
$membre = exigerConnexion();

$requete = $pdo->prepare('SELECT email, prenom FROM membre WHERE id = :id');
$requete->execute(['id' => $membre['id']]);
$compte = $requete->fetch();

// Si le compte a été supprimé de la base de données, on force une déconnexion
if ($compte === false) {
  deconnecter();
  header('Location: /connexion.php');
  exit;
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Vérification du jeton
  verifierCsrf();

  // Récupération des informations saisies
  $titre = $_POST['titre'] ?? '';
  $lieu = $_POST['lieu'] ?? '';
  $categorie = $_POST['categorie'] ?? '';
  $description = $_POST['description'] ?? '';
  $photo = $_FILES['photo'] ?? null;

  // Vérification de l'origine pour ignorer l'affichage des erreurs
  $origine = $_POST['origine'] ?? '';
  $skipErreurs = $origine === '/mes-signalements.php';

  if (!$skipErreurs) {
    // Gestion des erreurs
    if ($titre === '') { $erreurs['titre'] = 'Veuillez donner un titre à votre signalement'; }
    if ($lieu === '' || !in_array($lieu, LIEUX)) { $erreurs['lieu'] = 'Veuillez choisir un lieu parmi la liste'; }
    if ($categorie === '' || !in_array($categorie, CATEGORIES)) { $erreurs['categorie'] = 'Veuillez choisir une catégorie parmi la liste'; }
    if ($description === '') { $erreurs['description'] = 'Veuillez décrire votre problème'; }
    $erreurPhoto = verifierImage($photo);
    if ($erreurPhoto !== '') {
        $erreurs['photo'] = 'Veuillez mettre une photo de votre problème';
    }

    // Affichage temporaire des informations saisies en haut de la page
    // echo ($_POST['titre'] ?? '').'<br>';
    // echo ($_POST['lieu'] ?? '').'<br>';
    // echo ($_POST['categorie'] ?? '').'<br>';
    // echo ($_POST['description'] ?? '').'<br>';

    // Affichage temporaire des erreurs en haut de la page
    // foreach($erreurs as $erreur) { echo $erreur.'<br>'; }

    // S'il n'y a pas d'erreur et qu'on vienne pas de la liste des signalements
    if ($erreurs === []) {
      // Génèration du nom de l'image et rangement dans le dossier 'photos'
      $nom = rangerImage($photo, __DIR__.'/photos');
      // Création du nom de la miniture => 'mini-' + nom de l'image et toujours un jpg
      $miniature = 'mini-'.pathinfo($nom, PATHINFO_FILENAME).'.jpg';
      // Création de la miniature (400px de largeur) et rangement dans le dossier 'photos'
      creerMiniature(__DIR__.'/photos/'.$nom, __DIR__.'/photos/'.$miniature, 400);

      // Création du signalement dans la base de données
      $requete = $pdo->prepare(
        'INSERT INTO signalement (membre_id, titre, lieu, categorie, description, photo) VALUES (:membre_id, :titre, :lieu, :categorie, :description, :photo)'
      );
      $requete->execute([
        'membre_id' => $membre['id'],
        'titre' => $titre,
        'lieu' => $lieu,
        'categorie' => $categorie,
        'description' => $description,
        'photo' => $miniature
      ]);

      // Message flash pour confimer la réception du signalement
      $_SESSION['flash'] = 'Merci ! Nous avons bien reçu votre signalement.';
      $contenuMail = $titre."\n".$lieu.' • '.$categorie."\n--------------------------------------------------\n".$description;
      envoyerMail($compte['email'], 'Nous avons bien reçu votre signalement', $contenuMail);

      header('Location: /');
      exit;
    }
  }

  // S'il y a au moins un erreur => Renvoi d'une erreur 422 qui refuse la saisie du formulaire
  http_response_code(422);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <title>Faire un signalement</title>
  <link rel="stylesheet" href="/style.css">
</head>

<body>
  <h1>Bonjour <?= e($membre['prenom']) ?> !</h1>

  <form method="post" action="/deconnexion.php">
    <!-- Jeton de sécurité -->
    <?= champCsrf() ?>
    <button>Se déconnecter</button>
  </form>
  <br>
  <?php if ($flash !== null): ?><p class="flash"><?= e($flash) ?></p><?php endif; ?>
  <form class="formulaire" method="POST" enctype="multipart/form-data">
    <!-- Jeton de sécurité -->
    <?= champCsrf() ?>

    <!-- Titre -->
    <label for="titre">Titre du signalement :</label>
    <input type="text" name="titre" id="titre" required>
    <?php if (isset($erreurs['titre'])): ?><p class="erreur"><?= e($erreurs['titre']) ?></p><?php endif; ?>

    <!-- Lieu -->
    <label for="lieu">Lieu :</label>
    <select name="lieu" id="lieu" required>
      <option value="" selected disabled>Choisir un lieu</option>
      <option value="Bâtiment A">Bâtiment A</option>
      <option value="Bâtiment B">Bâtiment B</option>
      <option value="Bâtiment C">Bâtiment C</option>
      <option value="Bibliothèque">Bibliothèque</option>
      <option value="Cafétéria">Cafétéria</option>
      <option value="Parking">Parking</option>
    </select>
    <?php if (isset($erreurs['lieu'])): ?><p class="erreur"><?= e($erreurs['lieu']) ?></p><?php endif; ?>

    <!-- Catégorie -->
    <label for="categorie">Catégorie :</label>
    <select name="categorie" id="categorie" required>
      <option value="" selected disabled>Choisir une catégorie</option>
      <option value="Électricité">Électricité</option>
      <option value="Plomberie">Plomberie</option>
      <option value="Mobilier">Mobilier</option>
      <option value="Informatique">Informatique</option>
      <option value="Autre">Autre</option>
    </select>
    <?php if (isset($erreurs['categorie'])): ?><p class="erreur"><?= e($erreurs['categorie']) ?></p><?php endif; ?>

    <!-- Decription -->
    <label for="description">Description :</label>
    <textarea name="description" id="description" required></textarea>
    <?php if (isset($erreurs['description'])): ?><p class="erreur"><?= e($erreurs['description']) ?></p><?php endif; ?>

    <!-- Photo -->
    <label for="photo">Ajouter une photo :</label>
    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" required>
    <?php if (isset($erreurs['photo'])): ?><p class="erreur"><?= e($erreurs['photo']) ?></p><?php endif; ?>

    <!-- Envoi -->
    <button type="submit">Envoyer le signalement</button>
  </form>
  <br>
  <form method="post" action="/mes-signalements.php">
    <!-- Jeton de sécurité -->
    <?= champCsrf() ?>
    <button class="outline">Voir tes signalements</button>
  </form>
</body>

</html>