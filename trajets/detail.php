<?php
require_once __DIR__ . '/../includes/functions.php';
$moi = utilisateur();

$st = db()->prepare(SQL_TRAJETS . ' WHERE t.id = ?');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$t = $st->fetch();
if (!$t) {
    flash('erreur', 'Ce trajet n\'existe pas.');
    redirect('trajets/rechercher.php');
}
$titre = $t['ville_depart'] . ' → ' . $t['ville_arrivee'];

$st = db()->prepare('SELECT telephone, description, date_inscription FROM utilisateur WHERE id = ?');
$st->execute([$t['id_conducteur']]);
$conducteur = $st->fetch();
$note = note_moyenne((int) $t['id_conducteur']);

$estConducteur = $moi && (int) $moi['id'] === (int) $t['id_conducteur'];

// Passagers confirmés
$st = db()->prepare("SELECT r.*, u.prenom, u.nom, u.photo, u.telephone FROM reservation r
                     JOIN utilisateur u ON u.id = r.id_passager
                     WHERE r.id_trajet = ? AND r.statut IN ('confirmee', 'terminee')");
$st->execute([$t['id']]);
$passagers = $st->fetchAll();

// Demandes en attente (visibles par le conducteur)
$demandes = [];
if ($estConducteur) {
    $st = db()->prepare("SELECT r.*, u.prenom, u.nom, u.photo FROM reservation r
                         JOIN utilisateur u ON u.id = r.id_passager
                         WHERE r.id_trajet = ? AND r.statut = 'en_attente' ORDER BY r.date_reservation");
    $st->execute([$t['id']]);
    $demandes = $st->fetchAll();
}

// Réservation active de l'utilisateur connecté sur ce trajet
$maResa = null;
if ($moi && !$estConducteur) {
    $st = db()->prepare("SELECT * FROM reservation WHERE id_trajet = ? AND id_passager = ?
                         AND statut IN ('en_attente', 'confirmee', 'terminee') ORDER BY id DESC LIMIT 1");
    $st->execute([$t['id'], $moi['id']]);
    $maResa = $st->fetch() ?: null;
}

$estEntreElles = (int) $t['entre_elles'] === 1;
$reserveAuxFemmes = $estEntreElles && $moi && !est_femme($moi);   // RG-14
$peutReserver = !$estConducteur && !$maResa && !$reserveAuxFemmes && $t['statut'] === 'ouvert' && (int) $t['places_disponibles'] > 0
             && strtotime($t['date_heure_depart']) > time();

require __DIR__ . '/../includes/header.php';
?>
<a class="retour" href="javascript:history.back()">← Retour</a>

<div class="detail-grille">
    <div>
        <section class="carte detail-trajet">
            <p class="muted"><?= e(ucfirst(date_fr($t['date_heure_depart']))) ?> <?= badge_statut($t['statut']) ?>
                <?= $estEntreElles ? badge_entre_elles() : '' ?></p>
            <?php if ($estEntreElles): ?>
                <p class="info-elles"><?= icone('fleur', 16) ?> Trajet <strong>Entre Elles</strong> : une conductrice, uniquement des passagères.</p>
            <?php endif; ?>
            <ol class="itineraire">
                <li><span class="heure"><?= heure_fr($t['date_heure_depart']) ?></span><strong><?= e($t['ville_depart']) ?></strong></li>
                <li><span class="heure"></span><strong><?= e($t['ville_arrivee']) ?></strong></li>
            </ol>
            <?php if ($t['description']): ?>
                <div class="description"><?= nl2br(e($t['description'])) ?></div>
            <?php endif; ?>
            <ul class="infos-trajet">
                <li><?= icone('voiture') ?> <?= $t['marque'] ? e($t['marque'] . ' ' . $t['modele'] . ' · ' . $t['couleur']) : 'Véhicule non précisé' ?></li>
                <li><?= icone('utilisateurs') ?> <?= (int) $t['places_disponibles'] ?> place(s) disponible(s) sur <?= (int) $t['nb_places_total'] ?></li>
                <li><?= icone('portefeuille') ?> <?= prix((float) $t['prix_par_passager']) ?> par passager</li>
            </ul>
        </section>

        <section class="carte">
            <h2>Conducteur</h2>
            <a class="conducteur-ligne" href="<?= url('profil/profil.php?id=' . (int) $t['id_conducteur']) ?>">
                <?= avatar($t, 'l') ?>
                <span><strong><?= e($t['prenom'] . ' ' . $t['nom']) ?></strong><br><?= etoiles($note) ?>
                <br><small class="muted"><?= nb_trajets_realises((int) $t['id_conducteur']) ?> trajet(s) réalisé(s)</small></span>
            </a>
            <?php if ($conducteur['description']): ?><p><?= nl2br(e($conducteur['description'])) ?></p><?php endif; ?>
        </section>

        <section class="carte">
            <h2>Passagers (<?= count($passagers) ?>)</h2>
            <?php if (!$passagers): ?><p class="muted">Aucun passager confirmé pour le moment.</p><?php endif; ?>
            <ul class="liste-personnes">
                <?php foreach ($passagers as $p): ?>
                    <li><a href="<?= url('profil/profil.php?id=' . (int) $p['id_passager']) ?>"><?= avatar($p, 'xs') ?> <?= e($p['prenom']) ?></a>
                        <small class="muted"><?= (int) $p['nb_places'] ?> place(s)</small>
                        <?php if ($estConducteur): ?><small><?= icone('telephone', 13) ?> <?= e($p['telephone']) ?></small><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <aside class="detail-action">
        <div class="carte collante">
            <p class="gros-prix"><?= prix((float) $t['prix_par_passager']) ?> <small>/ passager</small></p>

            <?php if ($estConducteur): ?>
                <p>C'est votre trajet.</p>
                <?php if (in_array($t['statut'], ['ouvert', 'complet'], true)): ?>
                    <a class="btn btn-bloc btn-secondaire" href="<?= url('trajets/modifier.php?id=' . (int) $t['id']) ?>">Modifier le trajet</a>
                <?php endif; ?>
                <h3>Demandes en attente (<?= count($demandes) ?>)</h3>
                <?php foreach ($demandes as $d): ?>
                    <div class="demande">
                        <span><?= avatar($d, 'xs') ?> <?= e($d['prenom']) ?> · <?= (int) $d['nb_places'] ?> place(s)</span>
                        <form method="post" action="<?= url('reservations/gerer.php') ?>" class="boutons-demande">
                            <?= csrf_champ() ?>
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <input type="hidden" name="retour" value="trajets/detail.php?id=<?= (int) $t['id'] ?>">
                            <button class="btn btn-petit" name="action" value="accepter">Accepter</button>
                            <button class="btn btn-petit btn-danger" name="action" value="refuser">Refuser</button>
                        </form>
                    </div>
                <?php endforeach; ?>

            <?php elseif (!$moi): ?>
                <a class="btn btn-bloc btn-large" href="<?= url('auth/connexion.php') ?>">Se connecter pour réserver</a>
                <?php if ($estEntreElles): ?><small class="muted">Trajet réservé aux passagères.</small><?php endif; ?>

            <?php elseif ($reserveAuxFemmes && !$maResa): ?>
                <p class="info-elles"><?= icone('fleur', 16) ?> Ce trajet Entre Elles est réservé aux passagères.</p>
                <a class="btn btn-bloc btn-secondaire" href="<?= url('trajets/rechercher.php?depart=' . urlencode($t['ville_depart']) . '&arrivee=' . urlencode($t['ville_arrivee'])) ?>">Voir d'autres trajets sur ce parcours</a>

            <?php elseif ($maResa): ?>
                <p>Votre réservation : <?= badge_statut($maResa['statut']) ?><br>
                   <small class="muted"><?= (int) $maResa['nb_places'] ?> place(s)</small></p>
                <?php if ($maResa['statut'] === 'confirmee'): ?>
                    <p><?= icone('telephone', 16) ?> Contact du conducteur : <strong><?= e($conducteur['telephone']) ?></strong></p>
                <?php endif; ?>
                <?php if (in_array($maResa['statut'], ['en_attente', 'confirmee'], true)): ?>
                    <form method="post" action="<?= url('reservations/annuler.php') ?>" class="js-confirmer" data-message="Annuler votre réservation ?">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="id" value="<?= (int) $maResa['id'] ?>">
                        <button class="btn btn-bloc btn-danger" type="submit">Annuler ma réservation</button>
                    </form>
                <?php elseif ($maResa['statut'] === 'terminee'): ?>
                    <a class="btn btn-bloc" href="<?= url('avis/laisser_avis.php?reservation=' . (int) $maResa['id']) ?>">Laisser un avis</a>
                <?php endif; ?>

            <?php elseif ($peutReserver): ?>
                <form method="post" action="<?= url('reservations/reserver.php') ?>" class="form">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="id_trajet" value="<?= (int) $t['id'] ?>">
                    <label>Nombre de places
                        <select name="nb_places" id="nbPlacesResa" data-prix="<?= (float) $t['prix_par_passager'] ?>">
                            <?php for ($i = 1; $i <= min(4, (int) $t['places_disponibles']); $i++): ?>
                                <option value="<?= $i ?>"><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <p>Total : <strong id="totalResa"><?= prix((float) $t['prix_par_passager']) ?></strong></p>
                    <button class="btn btn-bloc btn-large" type="submit">Réserver</button>
                    <small class="muted">Le conducteur doit accepter votre demande. Le paiement se fait directement avec lui.</small>
                </form>

            <?php else: ?>
                <p class="muted">Ce trajet n'est plus réservable.</p>
            <?php endif; ?>
        </div>
        <?php if ($moi && !$estConducteur): ?>
            <p class="centre"><a class="lien-discret" href="<?= url('signalements/signaler.php?trajet=' . (int) $t['id']) ?>"><?= icone('drapeau', 14) ?> Signaler ce trajet</a></p>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
