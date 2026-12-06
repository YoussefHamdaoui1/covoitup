<?php
/**
 * Le passager note le conducteur après un trajet terminé.
 * RG-10 : seulement si la réservation est "terminée", une seule fois.
 */
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Laisser un avis';

$st = db()->prepare("SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_heure_depart, t.id_conducteur, c.prenom, c.nom, c.photo
                     FROM reservation r
                     JOIN trajet t ON t.id = r.id_trajet
                     JOIN utilisateur c ON c.id = t.id_conducteur
                     WHERE r.id = ? AND r.id_passager = ?");
$st->execute([(int) ($_GET['reservation'] ?? $_POST['reservation'] ?? 0), $u['id']]);
$r = $st->fetch();

if (!$r || $r['statut'] !== 'terminee') {
    flash('erreur', 'Vous pourrez laisser un avis une fois le trajet terminé.');
    redirect('reservations/mes_reservations.php');
}
$st = db()->prepare('SELECT COUNT(*) FROM avis WHERE id_reservation = ?');
$st->execute([$r['id']]);
if ($st->fetchColumn() > 0) {
    flash('info', 'Vous avez déjà laissé un avis pour ce trajet.');
    redirect('reservations/mes_reservations.php');
}

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $note = (int) ($_POST['note'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');
    if ($note < 1 || $note > 5) {
        $erreur = 'Choisissez une note entre 1 et 5 étoiles.';
    } elseif (mb_strlen($commentaire) > 500) {
        $erreur = 'Le commentaire ne doit pas dépasser 500 caractères.';
    } else {
        db()->prepare('INSERT INTO avis (note, commentaire, date_avis, id_reservation, id_auteur, id_cible) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$note, $commentaire ?: null, maintenant(), $r['id'], $u['id'], $r['id_conducteur']]);
        notifier((int) $r['id_conducteur'], $u['prenom'] . ' vous a laissé un avis ' . str_repeat('★', $note) . '.', 'profil/profil.php');
        flash('succes', 'Merci pour votre avis !');
        redirect('profil/profil.php?id=' . $r['id_conducteur']);
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="carte formulaire-etroit">
    <h1>Votre avis sur <?= e($r['prenom']) ?></h1>
    <p class="muted"><?= e($r['ville_depart'] . ' → ' . $r['ville_arrivee']) ?> · <?= e(date_fr($r['date_heure_depart'], false)) ?></p>
    <?php if ($erreur): ?><div class="alerte alerte-erreur"><?= e($erreur) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_champ() ?>
        <input type="hidden" name="reservation" value="<?= (int) $r['id'] ?>">
        <fieldset class="notation">
            <legend>Note</legend>
            <?php for ($i = 5; $i >= 1; $i--): ?>
                <input type="radio" id="n<?= $i ?>" name="note" value="<?= $i ?>" required>
                <label for="n<?= $i ?>" title="<?= $i ?> étoile(s)">★</label>
            <?php endfor; ?>
        </fieldset>
        <label>Commentaire (facultatif)
            <textarea name="commentaire" rows="4" maxlength="500" placeholder="Ponctualité, conduite, ambiance…"></textarea>
        </label>
        <button class="btn btn-large" type="submit">Publier l'avis</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
