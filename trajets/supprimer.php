<?php
/**
 * Suppression d'un trajet par son conducteur.
 * RG-09 : s'il y a des réservations, le trajet est annulé (pas supprimé)
 * et les passagers sont prévenus.
 */
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('trajets/mes_trajets.php');
}
verifier_csrf();

$st = db()->prepare("SELECT * FROM trajet WHERE id = ? AND id_conducteur = ? AND statut IN ('ouvert', 'complet')");
$st->execute([(int) ($_POST['id'] ?? 0), $u['id']]);
$t = $st->fetch();
if (!$t) {
    flash('erreur', 'Trajet introuvable ou déjà terminé.');
    redirect('trajets/mes_trajets.php');
}

$st = db()->prepare("SELECT * FROM reservation WHERE id_trajet = ? AND statut IN ('en_attente', 'confirmee')");
$st->execute([$t['id']]);
$reservations = $st->fetchAll();

if ($reservations) {
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE trajet SET statut = 'annule' WHERE id = ?")->execute([$t['id']]);
    $pdo->prepare("UPDATE reservation SET statut = 'annulee' WHERE id_trajet = ? AND statut IN ('en_attente', 'confirmee')")
        ->execute([$t['id']]);
    foreach ($reservations as $r) {
        notifier((int) $r['id_passager'], 'Le trajet ' . $t['ville_depart'] . ' → ' . $t['ville_arrivee'] . ' du '
            . date_fr($t['date_heure_depart'], false) . ' a été annulé par le conducteur.', 'reservations/mes_reservations.php');
    }
    $pdo->commit();
    flash('succes', 'Trajet annulé. Les ' . count($reservations) . ' passager(s) concerné(s) ont été prévenus.');
} else {
    db()->prepare('DELETE FROM trajet WHERE id = ?')->execute([$t['id']]);
    flash('succes', 'Trajet supprimé.');
}
redirect('trajets/mes_trajets.php');
