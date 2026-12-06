<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

$st = db()->prepare('SELECT * FROM vehicule WHERE id = ? AND id_conducteur = ?');
$st->execute([(int) ($_GET['id'] ?? 0), $u['id']]);
$vehicule = $st->fetch();
if (!$vehicule) {
    flash('erreur', 'Véhicule introuvable.');
    redirect('vehicules/liste.php');
}
require __DIR__ . '/form.php';
