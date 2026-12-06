<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Mes réservations';

$st = db()->prepare("SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_heure_depart, t.prix_par_passager, t.id_conducteur, t.entre_elles,
                            c.prenom, c.nom, c.photo, c.telephone,
                            (SELECT COUNT(*) FROM avis a WHERE a.id_reservation = r.id AND a.id_auteur = r.id_passager) AS avis_donne
                     FROM reservation r
                     JOIN trajet t ON t.id = r.id_trajet
                     JOIN utilisateur c ON c.id = t.id_conducteur
                     WHERE r.id_passager = ? ORDER BY t.date_heure_depart DESC");
$st->execute([$u['id']]);
$enCours = $historique = [];
foreach ($st->fetchAll() as $r) {
    if (in_array($r['statut'], ['en_attente', 'confirmee'], true)) {
        $enCours[] = $r;
    } else {
        $historique[] = $r;
    }
}
$enCours = array_reverse($enCours);

require __DIR__ . '/../includes/header.php';
?>
<div class="titre-section">
    <h1>Mes réservations</h1>
    <a class="btn" href="<?= url('trajets/rechercher.php') ?>">Trouver un trajet</a>
</div>

<div class="onglets" data-onglets>
    <button class="onglet actif" data-cible="enCours">À venir (<?= count($enCours) ?>)</button>
    <button class="onglet" data-cible="historique">Historique (<?= count($historique) ?>)</button>
</div>

<div id="enCours" class="panneau">
    <?php if (!$enCours): ?>
        <p class="vide-etat carte">Aucune réservation à venir. <a href="<?= url('trajets/rechercher.php') ?>">Rechercher un trajet</a></p>
    <?php endif; ?>
    <div class="liste-cartes">
    <?php foreach ($enCours as $r): ?>
        <div class="carte resa">
            <div>
                <strong class="resa-trajet"><?= e($r['ville_depart']) ?> → <?= e($r['ville_arrivee']) ?></strong>
                <?= (int) $r['entre_elles'] === 1 ? badge_entre_elles() : '' ?>
                <p class="muted"><?= e(ucfirst(date_fr($r['date_heure_depart']))) ?> à <?= heure_fr($r['date_heure_depart']) ?></p>
                <p>Conducteur : <a href="<?= url('profil/profil.php?id=' . (int) $r['id_conducteur']) ?>"><?= e($r['prenom']) ?></a>
                   <?php if ($r['statut'] === 'confirmee'): ?> · <?= icone('telephone', 14) ?> <?= e($r['telephone']) ?><?php endif; ?></p>
                <p><?= (int) $r['nb_places'] ?> place(s) · <?= prix($r['nb_places'] * (float) $r['prix_par_passager']) ?> au total</p>
            </div>
            <div class="resa-droite">
                <?= badge_statut($r['statut']) ?>
                <a class="btn btn-petit btn-secondaire" href="<?= url('trajets/detail.php?id=' . (int) $r['id_trajet']) ?>">Détails</a>
                <form method="post" action="<?= url('reservations/annuler.php') ?>" class="js-confirmer" data-message="Annuler cette réservation ?">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button class="btn btn-petit btn-danger" type="submit">Annuler</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<div id="historique" class="panneau" hidden>
    <?php if (!$historique): ?><p class="vide-etat carte">Pas encore d'historique.</p><?php endif; ?>
    <div class="liste-cartes">
    <?php foreach ($historique as $r): ?>
        <div class="carte resa">
            <div>
                <strong class="resa-trajet"><?= e($r['ville_depart']) ?> → <?= e($r['ville_arrivee']) ?></strong>
                <?= (int) $r['entre_elles'] === 1 ? badge_entre_elles() : '' ?>
                <p class="muted"><?= e(ucfirst(date_fr($r['date_heure_depart']))) ?> · avec <?= e($r['prenom']) ?></p>
            </div>
            <div class="resa-droite">
                <?= badge_statut($r['statut']) ?>
                <?php if ($r['statut'] === 'terminee' && !$r['avis_donne']): ?>
                    <a class="btn btn-petit" href="<?= url('avis/laisser_avis.php?reservation=' . (int) $r['id']) ?>">★ Laisser un avis</a>
                <?php elseif ($r['avis_donne']): ?>
                    <small class="muted"><?= icone('check', 14) ?> Avis donné</small>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
