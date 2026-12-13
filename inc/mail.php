<?php
declare(strict_types = 1);

// Envoyer un mail en texte simple. Renvoie true si le mail a été accepté pour l'envoi.

function envoyerMail(string $a, string $sujet, string $texte, ?string $repondreA = null): bool {
  $entetes = [
    'From' => 'Plateforme de signalements du Campus <site@signalementscampus.test>',
    'Content-Type' => 'text/plain; charset=UTF-8',
  ];
  if ($repondreA !== null) {
    $entetes['Reply-To'] = $repondreA;
  }

  return mail($a, mb_encode_mimeheader($sujet, 'UTF-8'), $texte, $entetes);
}