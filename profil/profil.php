<?php
require_once __DIR__ . '/../includes/functions.php';

$moi = utilisateur();
$id = (int) ($_GET['id'] ?? ($moi['id'] ?? 0));
if (!$id) {
    exiger_connexion();
}

$st = db()->prepare('SELECT * FROM utilisateur WHERE id = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    flash('erreur', 'Ce profil n\'existe pas.');
    redirect('index.php');
}
$estMoi = $moi && (int) $moi['id'] === $id;
$titre = $estMoi ? 'Mon profil' : 'Profil de ' . $p['prenom'];

$note = note_moyenne($id);
$nbTrajets = nb_trajets_realises($id);

$st = db()->prepare('SELECT * FROM vehicule WHERE id_conducteur = ?');
$st->execute([$id]);
$vehicules = $st->fetchAll();

$st = db()->prepare('SELECT a.*, u.prenom, u.nom, u.photo, t.ville_depart, t.ville_arrivee
                     FROM avis a
                     JOIN utilisateur u ON u.id = a.id_auteur
                     JOIN reservation r ON r.id = a.id_reservation
                     JOIN trajet t ON t.id = r.id_trajet
                     WHERE a.id_cible = ? ORDER BY a.date_avis DESC');
$st->execute([$id]);
$avis = $st->fetchAll();

$st = db()->prepare(SQL_TRAJETS . " WHERE t.id_conducteur = ? AND t.statut = 'ouvert' AND t.date_heure_depart > ?" . sql_visibilite_trajets() . "
                                    ORDER BY t.date_heure_depart LIMIT 4");
$st->execute([$id, maintenant()]);
$aVenir = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="profil-grille">
    <aside class="carte profil-carte">
        <?= avatar($p, 'xl') ?>
        <h1><?= e($p['prenom'] . ' ' . $p['nom']) ?></h1>
        <?= etoiles($note) ?>
        <?php if ($p['statut'] === 'suspendu'): ?><p><?= badge_statut('suspendu') ?></p><?php endif; ?>
        <?php if (est_femme($p) && (int) $p['mode_entre_elles'] === 1): ?><p><?= badge_entre_elles() ?></p><?php endif; ?>
        <ul class="profil-stats">
            <li><strong><?= $nbTrajets ?></strong> trajet<?= $nbTrajets > 1 ? 's' : '' ?> réalisé<?= $nbTrajets > 1 ? 's' : '' ?></li>
            <li><strong><?= count($avis) ?></strong> avis reçu<?= count($avis) > 1 ? 's' : '' ?></li>
            <li>Membre depuis <?= e(date_fr($p['date_inscription'], false)) ?></li>
        </ul>
        <?php if ($estMoi): ?>
            <ul class="profil-contact">
                <li><?= icone('email', 16) ?><?= e($p['email']) ?></li>
                <li><?= icone('telephone', 16) ?><?= e($p['telephone']) ?></li>
            </ul>
            <a class="btn btn-bloc" href="<?= url('profil/modifier_profil.php') ?>">Modifier mon profil</a>
        <?php elseif ($moi): ?>
            <a class="btn btn-secondaire btn-bloc" href="<?= url('signalements/signaler.php?utilisateur=' . $id) ?>">Signaler ce profil</a>
        <?php endif; ?>
    </aside>

    <div class="profil-contenu">
        <section class="carte">
            <h2>À propos</h2>
            <p><?= $p['description'] ? nl2br(e($p['description'])) : '<span class="muted">Aucune description pour le moment.</span>' ?></p>
        </section>

        <?php if ($vehicules): ?>
        <section class="carte">
            <h2>Véhicule<?= count($vehicules) > 1 ? 's' : '' ?></h2>
            <ul class="liste-simple">
                <?php foreach ($vehicules as $v): ?>
                    <li><?= icone('voiture') ?> <?= e($v['marque'] . ' ' . $v['modele']) ?> · <?= e($v['couleur']) ?> · <?= (int) $v['nb_places'] ?> places</li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <?php if ($aVenir): ?>
        <section>
            <h2>Prochains trajets proposés</h2>
            <div class="grille-trajets"><?php foreach ($aVenir as $t) echo carte_trajet($t); ?></div>
        </section>
        <?php endif; ?>

        <section class="carte">
            <h2>Avis reçus</h2>
            <?php if (!$avis): ?>
                <p class="muted">Aucun avis pour le moment.</p>
            <?php endif; ?>
            <?php foreach ($avis as $a): ?>
                <div class="avis">
                    <div class="avis-entete">
                        <a href="<?= url('profil/profil.php?id=' . (int) $a['id_auteur']) ?>"><?= avatar($a, 'xs') ?> <?= e($a['prenom']) ?></a>
                        <?= etoiles((float) $a['note']) ?>
                    </div>
                    <?php if ($a['commentaire']): ?><p><?= nl2br(e($a['commentaire'])) ?></p><?php endif; ?>
                    <small class="muted"><?= e($a['ville_depart'] . ' → ' . $a['ville_arrivee']) ?> · <?= e(date_fr($a['date_avis'], false)) ?></small>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
