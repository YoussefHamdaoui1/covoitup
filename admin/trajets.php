<?php
require_once __DIR__ . '/../includes/functions.php';
exiger_admin();
$titre = 'Supervision des trajets';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $st = db()->prepare('SELECT * FROM trajet WHERE id = ?');
    $st->execute([(int) ($_POST['id'] ?? 0)]);
    if ($t = $st->fetch()) {
        $texte = $t['ville_depart'] . ' → ' . $t['ville_arrivee'];
        // Les passagers concernés et le conducteur sont prévenus
        $st = db()->prepare("SELECT id_passager FROM reservation WHERE id_trajet = ? AND statut IN ('en_attente', 'confirmee')");
        $st->execute([$t['id']]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $idP) {
            notifier((int) $idP, 'Le trajet ' . $texte . ' a été retiré par l\'administrateur.', 'reservations/mes_reservations.php');
        }
        notifier((int) $t['id_conducteur'], 'Votre trajet ' . $texte . ' a été retiré par l\'administrateur.', 'trajets/mes_trajets.php');

        if (($_POST['action'] ?? '') === 'annuler') {
            db()->prepare("UPDATE trajet SET statut = 'annule' WHERE id = ?")->execute([$t['id']]);
            db()->prepare("UPDATE reservation SET statut = 'annulee' WHERE id_trajet = ? AND statut IN ('en_attente', 'confirmee')")->execute([$t['id']]);
            flash('succes', 'Trajet annulé.');
        } else {
            db()->prepare('DELETE FROM trajet WHERE id = ?')->execute([$t['id']]);
            flash('succes', 'Trajet supprimé.');
        }
    }
    redirect('admin/trajets.php');
}

$filtre = $_GET['statut'] ?? '';
$statuts = ['ouvert', 'complet', 'annule', 'termine'];
$sql = "SELECT t.*, u.prenom, u.nom,
        (SELECT COUNT(*) FROM reservation r WHERE r.id_trajet = t.id) AS nb_resas,
        (SELECT COUNT(*) FROM signalement s WHERE s.id_trajet_cible = t.id AND s.statut = 'ouvert') AS nb_signal
        FROM trajet t JOIN utilisateur u ON u.id = t.id_conducteur";
$params = [];
if (in_array($filtre, $statuts, true)) {
    $sql .= ' WHERE t.statut = ?';
    $params[] = $filtre;
} elseif ($filtre === 'entre_elles') {
    $sql .= ' WHERE t.entre_elles = 1';
}
$st = db()->prepare($sql . ' ORDER BY t.date_heure_depart DESC');
$st->execute($params);
$trajets = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h1>Administration</h1>
<?php require __DIR__ . '/nav.php'; ?>

<div class="filtres-puces">
    <a href="?" class="puce <?= $filtre === '' ? 'actif' : '' ?>">Tous</a>
    <?php foreach ($statuts as $s): ?>
        <a href="?statut=<?= $s ?>" class="puce <?= $filtre === $s ? 'actif' : '' ?>"><?= strip_tags(badge_statut($s)) ?></a>
    <?php endforeach; ?>
    <a href="?statut=entre_elles" class="puce <?= $filtre === 'entre_elles' ? 'actif' : '' ?>"><?= icone('fleur', 14) ?> Entre Elles</a>
</div>

<div class="tableau-conteneur"><table class="tableau">
    <thead><tr><th>#</th><th>Trajet</th><th>Conducteur</th><th>Départ</th><th>Places</th><th>Prix</th><th>Réservations</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($trajets as $t): ?>
        <tr>
            <td><?= (int) $t['id'] ?></td>
            <td><a href="<?= url('trajets/detail.php?id=' . (int) $t['id']) ?>"><?= e($t['ville_depart'] . ' → ' . $t['ville_arrivee']) ?></a>
                <?php if ($t['nb_signal']): ?><span class="badge badge-ko"><?= icone('drapeau', 13) ?> <?= (int) $t['nb_signal'] ?></span><?php endif; ?>
                <?= (int) $t['entre_elles'] === 1 ? badge_entre_elles() : '' ?></td>
            <td><a href="<?= url('profil/profil.php?id=' . (int) $t['id_conducteur']) ?>"><?= e($t['prenom'] . ' ' . $t['nom']) ?></a></td>
            <td><?= e(date('d/m/Y H:i', strtotime($t['date_heure_depart']))) ?></td>
            <td><?= (int) $t['places_disponibles'] ?> / <?= (int) $t['nb_places_total'] ?></td>
            <td><?= prix((float) $t['prix_par_passager']) ?></td>
            <td><?= (int) $t['nb_resas'] ?></td>
            <td><?= badge_statut($t['statut']) ?></td>
            <td class="actions-cellule">
                <?php if (in_array($t['statut'], ['ouvert', 'complet'], true)): ?>
                    <form method="post" class="js-confirmer" data-message="Annuler ce trajet ? Les passagers seront prévenus.">
                        <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                        <button class="btn btn-petit btn-secondaire" name="action" value="annuler">Annuler</button>
                    </form>
                <?php endif; ?>
                <form method="post" class="js-confirmer" data-message="Supprimer définitivement ce trajet et ses réservations ?">
                    <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                    <button class="btn btn-petit btn-danger" name="action" value="supprimer">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
