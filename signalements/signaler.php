<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Signaler';

$idUser = (int) ($_GET['utilisateur'] ?? $_POST['utilisateur'] ?? 0) ?: null;
$idTrajet = (int) ($_GET['trajet'] ?? $_POST['trajet'] ?? 0) ?: null;
$cible = '';

if ($idUser) {
    $st = db()->prepare('SELECT prenom, nom FROM utilisateur WHERE id = ?');
    $st->execute([$idUser]);
    $c = $st->fetch();
    $cible = $c ? 'le profil de ' . $c['prenom'] . ' ' . $c['nom'] : '';
} elseif ($idTrajet) {
    $st = db()->prepare('SELECT ville_depart, ville_arrivee FROM trajet WHERE id = ?');
    $st->execute([$idTrajet]);
    $c = $st->fetch();
    $cible = $c ? 'le trajet ' . $c['ville_depart'] . ' → ' . $c['ville_arrivee'] : '';
}
if ($cible === '' || $idUser === (int) $u['id']) {
    flash('erreur', 'Élément à signaler introuvable.');
    redirect('index.php');
}

$motifs = ['Comportement inapproprié', 'Annonce incorrecte', 'Absence au rendez-vous', 'Conduite dangereuse', 'Faux profil', 'Autre'];
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $motif = $_POST['motif'] ?? '';
    $description = trim($_POST['description'] ?? '');
    if (!in_array($motif, $motifs, true)) {
        $erreur = 'Choisissez un motif.';
    } else {
        db()->prepare("INSERT INTO signalement (motif, description, date_signalement, statut, id_auteur, id_utilisateur_cible, id_trajet_cible)
                       VALUES (?, ?, ?, 'ouvert', ?, ?, ?)")
            ->execute([$motif, $description ?: null, maintenant(), $u['id'], $idUser, $idTrajet]);
        // Les administrateurs sont prévenus
        foreach (db()->query("SELECT id FROM utilisateur WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN) as $idAdmin) {
            notifier((int) $idAdmin, 'Nouveau signalement : ' . $motif . '.', 'admin/signalements.php');
        }
        flash('succes', 'Merci, votre signalement a été transmis à l\'équipe CovoitUp.');
        redirect($idTrajet ? 'trajets/detail.php?id=' . $idTrajet : 'profil/profil.php?id=' . $idUser);
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="carte formulaire-etroit">
    <h1>Signaler <?= e($cible) ?></h1>
    <?php if ($erreur): ?><div class="alerte alerte-erreur"><?= e($erreur) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_champ() ?>
        <input type="hidden" name="utilisateur" value="<?= (int) $idUser ?>">
        <input type="hidden" name="trajet" value="<?= (int) $idTrajet ?>">
        <label>Motif
            <select name="motif" required>
                <option value="">Choisir…</option>
                <?php foreach ($motifs as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Détails <textarea name="description" rows="4" maxlength="1000" placeholder="Expliquez ce qui s'est passé"></textarea></label>
        <div class="actions">
            <button class="btn btn-danger" type="submit">Envoyer le signalement</button>
            <a class="btn btn-secondaire" href="javascript:history.back()">Annuler</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
