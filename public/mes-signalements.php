<?php
declare(strict_types = 1);

require __DIR__.'/../inc/config.php';
require __DIR__.'/../inc/auth.php';
require __DIR__.'/../inc/image.php';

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

  // S'il n'y a pas d'erreur
  // if ($erreurs === []) {

  //   header('Location: /');
  //   exit;
  // }

  // S'il y a au moins un erreur => Renvoi d'une erreur 422 qui refuse la saisie du formulaire
  http_response_code(422);
}

// Récupération de tous les signalements associés au compte du membre
$requeteSignalements = $pdo->prepare('SELECT * FROM signalement WHERE membre_id = :membre_id');
$requeteSignalements->execute(['membre_id' => $membre['id']]);
$signalements = $requeteSignalements->fetchAll();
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
  <h3>Voici vos signalements (<?= count($signalements) ?>)</h3>
  <div class="liste-signalements">
    <?php foreach ($signalements as $signalement): ?>
    <div class="signalement">
      <img src="photos/<?= e($signalement['photo']) ?>" alt="Photo du signalement #<?= e((string) $signalement['id']) ?> '<?= e($signalement['titre']) ?>'">
      <div>
        <h3><?= e($signalement['titre']) ?> (#<?= e((string) $signalement['id']) ?>)</h3>
        <h4><?= e($signalement['lieu']) ?> • <?= e($signalement['categorie']) ?></h4>
        <p><?= e($signalement['description']) ?></p>
        <p><span class="en-attente"><?= e($signalement['statut']) ?></span><?= date('d/m/Y', strtotime($signalement['cree_le'])) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <br>
  <form method="post" action="/signaler.php">
    <!-- Jeton de sécurité -->
    <?= champCsrf() ?>
    <input type="hidden" name="origine" value="<?= e($_SERVER['REQUEST_URI']) ?>">
    <button class="outline">Revenir à la page de signalement</button>
  </form>
</body>

</html>