<?php
declare(strict_types = 1);

// inc/image.php : tout ce qui concerne les images

// --------------------------------------------------

// Les extensions d'image acceptées
const TYPES_IMAGE = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

// La taille maximale en octets : 2 × 1024 × 1024 = 2 097 152 octets, soit 2 Mo
const TAILLE_MAX = 2 * 1024 * 1024;

// --------------------------------------------------

// Vérifier un fichier reçu dans $_FILES. Renvoie un message d'erreur ou '' si tout va bien
// $fichier est $_FILES['photo'] : un tableau [name, type, tmp_name, error, size]
// ?array : un tableau, ou null si le champ photo n'existait pas dans l'envoi
// Les tests vont du plus simple au plus précis ; return arrête la fonction à la première erreur
function verifierImage(?array $fichier): string {
  // Erreur (4) si le champ est vide (aucun fichier n'a été choisi)
  if ($fichier === null || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
    return 'Choisissez une image';
  }

  // Erreur (!= 0) si l'envoi a échoué (le plus souvent car le fichier dépasse)
  if ($fichier['error'] !== UPLOAD_ERR_OK) {
    return 'L\'envoi a échoué (fichier trop lourd ?)';
  }

  // Vérification que le poids de l'image est inférieure à la taille limite (TAILLE_MAX)
  if ($fichier['size'] > TAILLE_MAX) {
    return 'L\'image dépasse 2 Mo';
  }

  // La VRAIE extension, qui est lue dans les premiers octets du fichier (l'extension est modifiable par l'utilisateur mais les octets ne mentent jamais)
  $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);

  // Vérification que l'extension est bien dans la liste de celles qui sont acceptées
  if (!isset(TYPES_IMAGE[$type])) {
    return 'Formats acceptés : JPEG, PNG ou WebP';
  }

  // S'il n'y a aucune erreur
  return '';
}

// Ranger l'image dans $dossier sous un nom choisi par le site
function rangerImage(array $fichier, string $dossier): string {
  // L'extension vient du vrai type (finfo), jamais du nom envoyé
  $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);

  // Génération d'un nom de fichier impossible à deviner
  $nom = bin2hex(random_bytes(8)) . '.' . TYPES_IMAGE[$type];

  // Rangement de l'image dans $dossier => Affiche une erreur si $dossier n'existe pas
  if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom)) {
      throw new RuntimeException("Impossible de ranger l'image dans $dossier : ce dossier existe-t-il ?");
  }
  // Renvoie le nom de fichier généré
  return $nom;
}

// Créer une miniature JPEG de $largeur pixels de large (la hauteur suit les proportions)
function creerMiniature(string $source, string $cible, int $largeur): void {
  // Lecture de l'image
  $image = imagecreatefromstring(file_get_contents($source));

  // Redimensionnement de l'image
  $mini = imagescale($image, $largeur);

  // Enregisrement de la miniature
  imagejpeg($mini, $cible, 80);
}