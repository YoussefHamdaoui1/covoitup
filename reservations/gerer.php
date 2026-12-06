<?php
/**
 * Le conducteur accepte ou refuse les demandes de réservation sur ses trajets.
 */
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Demandes de réservation';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $retour = $_POST['retour'] ?? 'reservations/gerer.php';
    if (!preg_match('#^[a-z_/]+\.php(\?id=\d+)?$#', $retour)) {
        $retour = 'reservations/gerer.php';
    }

    $st = db()->prepare("SELECT r.*, t.places_disponibles, t.ville_depart, t.ville_arrivee, t.id AS trajet_id,
                                t.entre_elles, p.genre AS genre_passager
                         FROM reservation r JOIN trajet t ON t.id = r.id_trajet
                         JOIN utilisateur p ON p.id = r.id_passager
                         WHERE r.id = ? AND t.id_conducteur = ? AND r.statut = 'en_attente' AND t.statut IN ('ouvert', 'complet')");
    $st->execute([(int) ($_POST['id'] ?? 0), $u['id']]);
    $r = $st->fetch();

    if (!$r) {
        flash('erreur', 'Cette demande n\'est plus en attente.');
        redirect($retour);
    }
    $trajetTexte = $r['ville_depart'] . ' → ' . $r['ville_arrivee'];

    if (($_POST['action'] ?? '') === 'accepter') {
        if ((int) $r['entre_elles'] === 1 && $r['genre_passager'] !== 'femme') {   // RG-14
            flash('erreur', 'Ce trajet est Entre Elles : seules des passagères peuvent être acceptées.');
            redirect($retour);
        }
        $pdo = db();
        $pdo->beginTransaction();
        // Verrouille le trajet et la demande : deux acceptations simultanées ne peuvent pas vendre la même place
        $st = $pdo->prepare('SELECT places_disponibles FROM trajet WHERE id = ? FOR UPDATE');
        $st->execute([$r['trajet_id']]);
        $places = (int) $st->fetchColumn();
        $st = $pdo->prepare('SELECT statut FROM reservation WHERE id = ? FOR UPDATE');
        $st->execute([$r['id']]);
        if ($st->fetchColumn() !== 'en_attente') {
            $pdo->rollBack();
            flash('erreur', 'Cette demande n\'est plus en attente.');
            redirect($retour);
        }
        if ((int) $r['nb_places'] > $places) {                              // RG-07
            $pdo->rollBack();
            flash('erreur', 'Pas assez de places disponibles pour accepter cette demande.');
            redirect($retour);
        }
        $pdo->prepare("UPDATE reservation SET statut = 'confirmee' WHERE id = ?")->execute([$r['id']]);
        // RG-08 : les places disponibles diminuent
        $reste = $places - (int) $r['nb_places'];
        $pdo->prepare('UPDATE trajet SET places_disponibles = ?, statut = ? WHERE id = ?')
            ->execute([$reste, $reste > 0 ? 'ouvert' : 'complet', $r['trajet_id']]);
        notifier((int) $r['id_passager'], 'Votre réservation ' . $trajetTexte . ' a été confirmée.', 'trajets/detail.php?id=' . $r['trajet_id']);
        $pdo->commit();
        flash('succes', 'Réservation acceptée.');
    } else {
        db()->prepare("UPDATE reservation SET statut = 'refusee' WHERE id = ?")->execute([$r['id']]);
        notifier((int) $r['id_passager'], 'Votre demande pour ' . $trajetTexte . ' a été refusée.', 'reservations/mes_reservations.php');
        flash('info', 'Demande refusée.');
    }
    redirect($retour);
}

$st = db()->prepare("SELECT r.*, u.prenom, u.nom, u.photo, t.ville_depart, t.ville_arrivee, t.date_heure_depart, t.places_disponibles
                     FROM reservation r
                     JOIN trajet t ON t.id = r.id_trajet
                     JOIN utilisateur u ON u.id = r.id_passager
                     WHERE t.id_conducteur = ? ORDER BY r.statut = 'en_attente' DESC, r.date_reservation DESC LIMIT 50");
$st->execute([$u['id']]);
$toutes = $st->fetchAll();
$enAttente = array_filter($toutes, fn($r) => $r['statut'] === 'en_attente');
$traitees  = array_filter($toutes, fn($r) => $r['statut'] !== 'en_attente');

require __DIR__ . '/../includes/header.php';
?>
<h1>Demandes reçues</h1>

<h2>En attente de votre réponse (<?= count($enAttente) ?>)</h2>
<?php if (!$enAttente): ?>
    <p class="vide-etat carte">Aucune demande en attente.</p>
<?php else: ?>
    <div class="liste-cartes">
    <?php foreach ($enAttente as $r): ?>
        <div class="carte demande-carte">
            <a href="<?= url('profil/profil.php?id=' . (int) $r['id_passager']) ?>" class="conducteur-ligne">
                <?= avatar($r, 'l') ?>
                <span><strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong><br><?= etoiles(note_moyenne((int) $r['id_passager'])) ?></span>
            </a>
            <div>
                <strong><?= e($r['ville_depart'] . ' → ' . $r['ville_arrivee']) ?></strong><br>
                <small class="muted"><?= e(date_fr($r['date_heure_depart'])) ?> à <?= heure_fr($r['date_heure_depart']) ?></small><br>
                <?= (int) $r['nb_places'] ?> place(s) demandée(s) · <?= (int) $r['places_disponibles'] ?> disponible(s)
            </div>
            <form method="post" class="boutons-demande">
                <?= csrf_champ() ?>
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="btn" name="action" value="accepter">Accepter</button>
                <button class="btn btn-danger" name="action" value="refuser">Refuser</button>
            </form>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($traitees): ?>
    <h2>Historique</h2>
    <div class="tableau-conteneur"><table class="tableau">
        <thead><tr><th>Passager</th><th>Trajet</th><th>Date du trajet</th><th>Places</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($traitees as $r): ?>
            <tr>
                <td><?= avatar($r, 'xs') ?> <?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
                <td><a href="<?= url('trajets/detail.php?id=' . (int) $r['id_trajet']) ?>"><?= e($r['ville_depart'] . ' → ' . $r['ville_arrivee']) ?></a></td>
                <td><?= e(date_fr($r['date_heure_depart'], false)) ?></td>
                <td><?= (int) $r['nb_places'] ?></td>
                <td><?= badge_statut($r['statut']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
