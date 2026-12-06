<?php
/**
 * Création d'une demande de réservation (statut "en attente").
 */
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('trajets/rechercher.php');
}
verifier_csrf();

$idTrajet = (int) ($_POST['id_trajet'] ?? 0);
$nb = (int) ($_POST['nb_places'] ?? 0);

$st = db()->prepare('SELECT * FROM trajet WHERE id = ?');
$st->execute([$idTrajet]);
$t = $st->fetch();
$retour = 'trajets/detail.php?id=' . $idTrajet;

if (!$t || $t['statut'] !== 'ouvert' || strtotime($t['date_heure_depart']) <= time()) {
    flash('erreur', 'Ce trajet n\'est plus réservable.');
    redirect($retour);
}
if ((int) $t['id_conducteur'] === (int) $u['id']) {                       // RG-06
    flash('erreur', 'Vous ne pouvez pas réserver votre propre trajet.');
    redirect($retour);
}
if ((int) $t['entre_elles'] === 1 && !est_femme($u)) {                   // RG-14
    flash('erreur', 'Ce trajet Entre Elles est réservé aux passagères.');
    redirect($retour);
}
if ($nb < 1 || $nb > (int) $t['places_disponibles']) {                  // RG-07
    flash('erreur', 'Il ne reste que ' . (int) $t['places_disponibles'] . ' place(s) sur ce trajet.');
    redirect($retour);
}
$st = db()->prepare("SELECT COUNT(*) FROM reservation WHERE id_trajet = ? AND id_passager = ? AND statut IN ('en_attente', 'confirmee')");
$st->execute([$idTrajet, $u['id']]);
if ($st->fetchColumn() > 0) {
    flash('erreur', 'Vous avez déjà une réservation sur ce trajet.');
    redirect($retour);
}

db()->prepare("INSERT INTO reservation (nb_places, date_reservation, statut, id_passager, id_trajet) VALUES (?, ?, 'en_attente', ?, ?)")
    ->execute([$nb, maintenant(), $u['id'], $idTrajet]);

notifier((int) $t['id_conducteur'], $u['prenom'] . ' demande ' . $nb . ' place(s) pour ' . $t['ville_depart'] . ' → ' . $t['ville_arrivee'] . '.',
         'reservations/gerer.php');

flash('succes', 'Demande envoyée ! Vous serez prévenu dès que le conducteur l\'aura acceptée.');
redirect('reservations/mes_reservations.php');
