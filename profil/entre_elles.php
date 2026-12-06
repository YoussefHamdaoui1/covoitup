<?php
/**
 * Active ou désactive le mode « Entre Elles » (bouton du menu et page profil).
 * Réservé aux membres dont le genre est "femme".
 */
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('profil/modifier_profil.php');
}
verifier_csrf();

// Retour sur la page d'origine (chemin interne uniquement, pas d'URL externe)
$retour = $_POST['retour'] ?? 'index.php';
if (!preg_match('#^[a-z_/]+\.php(\?[\w=&%+.\-]*)?$#i', $retour)) {
    $retour = 'index.php';
}

if (!est_femme($u)) {
    flash('erreur', 'Le mode Entre Elles est réservé aux membres femmes.');
    redirect($retour);
}

$actif = ($_POST['actif'] ?? '') === '1' ? 1 : 0;
db()->prepare('UPDATE utilisateur SET mode_entre_elles = ? WHERE id = ?')->execute([$actif, $u['id']]);

flash($actif ? 'succes' : 'info', $actif
    ? 'Mode Entre Elles activé : vous ne voyez plus que des trajets avec une conductrice et des passagères.'
    : 'Mode Entre Elles désactivé : tous les trajets sont de nouveau visibles.');
redirect($retour);
