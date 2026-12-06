<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Mes trajets';

$st = db()->prepare("SELECT t.*, v.marque, v.modele,
        (SELECT COUNT(*) FROM reservation r WHERE r.id_trajet = t.id AND r.statut = 'en_attente') AS demandes,
        (SELECT COALESCE(SUM(nb_places), 0) FROM reservation r WHERE r.id_trajet = t.id AND r.statut IN ('confirmee', 'terminee')) AS passagers
    FROM trajet t LEFT JOIN vehicule v ON v.id = t.id_vehicule
    WHERE t.id_conducteur = ? ORDER BY t.date_heure_depart DESC");
$st->execute([$u['id']]);
$aVenir = $passes = [];
foreach ($st->fetchAll() as $t) {
    if (in_array($t['statut'], ['ouvert', 'complet'], true)) {
        $aVenir[] = $t;
    } else {
        $passes[] = $t;
    }
}
$aVenir = array_reverse($aVenir); // le plus proche en premier

function ligne_trajet(array $t, bool $actions): void { ?>
    <tr>
        <td><strong><?= e($t['ville_depart']) ?> → <?= e($t['ville_arrivee']) ?></strong>
            <?= (int) $t['entre_elles'] === 1 ? badge_entre_elles() : '' ?><br>
            <small class="muted"><?= e($t['marque'] . ' ' . $t['modele']) ?></small></td>
        <td><?= e(date_fr($t['date_heure_depart'])) ?><br><small><?= heure_fr($t['date_heure_depart']) ?></small></td>
        <td><?= (int) $t['passagers'] ?> / <?= (int) $t['nb_places_total'] ?></td>
        <td><?= prix((float) $t['prix_par_passager']) ?></td>
        <td><?= badge_statut($t['statut']) ?>
            <?php if ($t['demandes'] > 0): ?><br><a class="badge badge-attente" href="<?= url('reservations/gerer.php') ?>"><?= (int) $t['demandes'] ?> demande(s)</a><?php endif; ?></td>
        <td class="actions-cellule">
            <a class="btn btn-petit btn-secondaire" href="<?= url('trajets/detail.php?id=' . (int) $t['id']) ?>">Voir</a>
            <?php if ($actions): ?>
                <a class="btn btn-petit btn-secondaire" href="<?= url('trajets/modifier.php?id=' . (int) $t['id']) ?>">Modifier</a>
                <form method="post" action="<?= url('trajets/supprimer.php') ?>" class="js-confirmer"
                      data-message="<?= $t['passagers'] > 0 || $t['demandes'] > 0 ? 'Ce trajet a des réservations : il sera annulé et les passagers prévenus. Continuer ?' : 'Supprimer ce trajet ?' ?>">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <button class="btn btn-petit btn-danger" type="submit"><?= $t['passagers'] > 0 || $t['demandes'] > 0 ? 'Annuler' : 'Supprimer' ?></button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
<?php }

require __DIR__ . '/../includes/header.php';
?>
<div class="titre-section">
    <h1>Mes trajets (conducteur)</h1>
    <a class="btn" href="<?= url('trajets/publier.php') ?>">+ Publier un trajet</a>
</div>

<h2>À venir</h2>
<?php if (!$aVenir): ?>
    <p class="vide-etat carte">Aucun trajet à venir. <a href="<?= url('trajets/publier.php') ?>">Proposez-en un !</a></p>
<?php else: ?>
    <div class="tableau-conteneur"><table class="tableau">
        <thead><tr><th>Trajet</th><th>Départ</th><th>Passagers</th><th>Prix</th><th>Statut</th><th></th></tr></thead>
        <tbody><?php foreach ($aVenir as $t) ligne_trajet($t, true); ?></tbody>
    </table></div>
<?php endif; ?>

<?php if ($passes): ?>
    <h2>Historique</h2>
    <div class="tableau-conteneur"><table class="tableau">
        <thead><tr><th>Trajet</th><th>Départ</th><th>Passagers</th><th>Prix</th><th>Statut</th><th></th></tr></thead>
        <tbody><?php foreach ($passes as $t) ligne_trajet($t, false); ?></tbody>
    </table></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
