<?php
declare(strict_types = 1);

// inc/auth.php : les quatre fonctions de l'authentification, utilisées par toutes les pages
// À charger APRÈS inc/outils.php (ou inc/config.php, qui le charge) : la session doit être démarrée

// --------------------------------------------------

// Le membre connecté : ['id', 'prenom'] ou null si personne n'est connecté
// ?array : la fonction renvoie un tableau ou null
function membreConnecte(): ?array {
  return $_SESSION['membre'] ?? null;
}

// Retenir le membre dans la session. À appeler SEULEMENT après password_verify()
// $membre : la ligne lue dans la table membre (id, prenom…)
function connecter(array $membre): void {
  // Un NOUVEL identifiant de session au moment où le visiteur se connecte
  session_regenerate_id(true);

  // Définition des informations de session
  $_SESSION['membre'] = ['id' => $membre['id'], 'prenom' => $membre['prenom']];
}

// Oublier le membre : la session est vidée et son identifiant changé
function deconnecter(): void {
  // Suppression de la session : le membre, le jeton CSRF, tout tout tout
  $_SESSION = [];

  // L'ancienne session est supprimée du serveur
  session_regenerate_id(true);
}

// En haut de chaque page réservée : rend le membre connecté
// Si le visiteur n'est pas conneté => redirection vers la page de connexion
function exigerConnexion(): array {
  $membre = membreConnecte();
  if ($membre === null) {
    $_SESSION['flash'] = 'Connectez-vous pour voir cette page';
    header('Location: /connexion.php');
    exit;
  }
  return $membre;
}