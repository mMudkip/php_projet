<?php
declare(strict_types = 1);

// inc/outils.php : la sécurité des formulaires

// --------------------------------------------------

// Démarre la session, permet à PHP de retrouver la session du visiteur via un cookie
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

// XSS
function e(?string $texte): string {
  return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// CSRF
// Création du jeton
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Renvoie un input de texte caché qui contient le jeton
function champCsrf(): string {
  return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/**
 * Étape 3 : vérifier le jeton reçu, en haut de chaque traitement de formulaire.
 * Jeton absent ou différent : erreur 403 (« interdit ») et arrêt du script.
 */

// Vérification du jeton => Renvoie une erreur 403 si le jeton est différent ou manquant
function verifierCsrf(): void {
  // Le jeton ou '' s'il n'existe pas
  $recu = $_POST['csrf'] ?? '';
  // Vérification
  if (!is_string($recu) || !hash_equals($_SESSION['csrf'], $recu)) {
    http_response_code(403);
    exit('Requête refusée');
  }
}