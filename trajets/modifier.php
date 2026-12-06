<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

$st = db()->prepare("SELECT * FROM trajet WHERE id = ? AND id_conducteur = ? AND statut IN ('ouvert', 'complet')");
$st->execute([(int) ($_GET['id'] ?? 0), $u['id']]);
$trajet = $st->fetch();
if (!$trajet) {
    flash('erreur', 'Ce trajet ne peut plus être modifié.');
    redirect('trajets/mes_trajets.php');
}
require __DIR__ . '/form.php';
