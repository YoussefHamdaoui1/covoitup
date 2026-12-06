<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('vehicules/liste.php');
}
verifier_csrf();
$id = (int) ($_POST['id'] ?? 0);

// On refuse la suppression si le véhicule sert à un trajet à venir
$st = db()->prepare("SELECT COUNT(*) FROM trajet WHERE id_vehicule = ? AND statut IN ('ouvert', 'complet')");
$st->execute([$id]);
if ($st->fetchColumn() > 0) {
    flash('erreur', 'Ce véhicule est utilisé pour un trajet à venir : annulez ou modifiez d\'abord ce trajet.');
    redirect('vehicules/liste.php');
}

$st = db()->prepare('DELETE FROM vehicule WHERE id = ? AND id_conducteur = ?');
$st->execute([$id, $u['id']]);
flash($st->rowCount() ? 'succes' : 'erreur', $st->rowCount() ? 'Véhicule supprimé.' : 'Véhicule introuvable.');
redirect('vehicules/liste.php');
