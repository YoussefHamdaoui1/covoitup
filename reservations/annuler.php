<?php
/**
 * Annulation d'une réservation par le passager.
 * RG-08 : si la réservation était confirmée, les places sont rendues au trajet.
 */
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('reservations/mes_reservations.php');
}
verifier_csrf();

$st = db()->prepare("SELECT r.*, t.ville_depart, t.ville_arrivee, t.id_conducteur, t.date_heure_depart
                     FROM reservation r JOIN trajet t ON t.id = r.id_trajet
                     WHERE r.id = ? AND r.id_passager = ? AND r.statut IN ('en_attente', 'confirmee')");
$st->execute([(int) ($_POST['id'] ?? 0), $u['id']]);
$r = $st->fetch();

if (!$r || strtotime($r['date_heure_depart']) <= time()) {
    flash('erreur', 'Cette réservation ne peut plus être annulée.');
    redirect('reservations/mes_reservations.php');
}

$pdo = db();
$pdo->beginTransaction();
$pdo->prepare("UPDATE reservation SET statut = 'annulee' WHERE id = ?")->execute([$r['id']]);
if ($r['statut'] === 'confirmee') {
    $pdo->prepare("UPDATE trajet SET places_disponibles = places_disponibles + ?, statut = 'ouvert' WHERE id = ?")
        ->execute([$r['nb_places'], $r['id_trajet']]);
}
notifier((int) $r['id_conducteur'], $u['prenom'] . ' a annulé sa réservation pour ' . $r['ville_depart'] . ' → ' . $r['ville_arrivee'] . '.',
         'trajets/detail.php?id=' . $r['id_trajet']);
$pdo->commit();

flash('succes', 'Réservation annulée.');
redirect('reservations/mes_reservations.php');
