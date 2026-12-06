<?php
require_once __DIR__ . '/../includes/functions.php';
exiger_admin();
$titre = 'Signalements';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $st = db()->prepare('SELECT * FROM signalement WHERE id = ?');
    $st->execute([$id]);
    if ($s = $st->fetch()) {
        if ($action === 'suspendre' && $s['id_utilisateur_cible']) {
            db()->prepare("UPDATE utilisateur SET statut = 'suspendu' WHERE id = ? AND role = 'user'")->execute([$s['id_utilisateur_cible']]);
        }
        if ($action === 'annuler_trajet' && $s['id_trajet_cible']) {
            db()->prepare("UPDATE trajet SET statut = 'annule' WHERE id = ? AND statut IN ('ouvert', 'complet')")->execute([$s['id_trajet_cible']]);
            db()->prepare("UPDATE reservation SET statut = 'annulee' WHERE id_trajet = ? AND statut IN ('en_attente', 'confirmee')")->execute([$s['id_trajet_cible']]);
        }
        $nouveau = $action === 'rouvrir' ? 'ouvert' : 'traite';
        db()->prepare('UPDATE signalement SET statut = ? WHERE id = ?')->execute([$nouveau, $id]);
        if ($nouveau === 'traite') {
            notifier((int) $s['id_auteur'], 'Votre signalement « ' . $s['motif'] . ' » a été traité. Merci !', null);
        }
        flash('succes', 'Signalement mis à jour.');
    }
    redirect('admin/signalements.php');
}

$signalements = db()->query("SELECT s.*, a.prenom AS a_prenom, a.nom AS a_nom,
        c.prenom AS c_prenom, c.nom AS c_nom, c.statut AS c_statut,
        t.ville_depart, t.ville_arrivee, t.statut AS t_statut
    FROM signalement s
    JOIN utilisateur a ON a.id = s.id_auteur
    LEFT JOIN utilisateur c ON c.id = s.id_utilisateur_cible
    LEFT JOIN trajet t ON t.id = s.id_trajet_cible
    ORDER BY s.statut = 'ouvert' DESC, s.date_signalement DESC")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h1>Administration</h1>
<?php require __DIR__ . '/nav.php'; ?>

<?php if (!$signalements): ?>
    <p class="vide-etat carte"><?= icone('check', 18) ?> Aucun signalement.</p>
<?php endif; ?>
<div class="liste-cartes">
<?php foreach ($signalements as $s): ?>
    <div class="carte signalement <?= $s['statut'] === 'ouvert' ? 'ouvert' : '' ?>">
        <div>
            <p><?= badge_statut($s['statut']) ?> <strong><?= e($s['motif']) ?></strong></p>
            <p>Cible :
                <?php if ($s['id_utilisateur_cible']): ?>
                    profil de <a href="<?= url('profil/profil.php?id=' . (int) $s['id_utilisateur_cible']) ?>"><?= e($s['c_prenom'] . ' ' . $s['c_nom']) ?></a> <?= badge_statut($s['c_statut']) ?>
                <?php elseif ($s['id_trajet_cible']): ?>
                    trajet <a href="<?= url('trajets/detail.php?id=' . (int) $s['id_trajet_cible']) ?>"><?= e($s['ville_depart'] . ' → ' . $s['ville_arrivee']) ?></a> <?= badge_statut($s['t_statut']) ?>
                <?php endif; ?>
            </p>
            <?php if ($s['description']): ?><p class="description"><?= nl2br(e($s['description'])) ?></p><?php endif; ?>
            <small class="muted">Signalé par <?= e($s['a_prenom'] . ' ' . $s['a_nom']) ?> le <?= e(date_fr($s['date_signalement'], false)) ?></small>
        </div>
        <form method="post" class="actions-colonne">
            <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <?php if ($s['statut'] === 'ouvert'): ?>
                <button class="btn btn-petit" name="action" value="traiter">Marquer comme traité</button>
                <?php if ($s['id_utilisateur_cible'] && $s['c_statut'] === 'actif'): ?>
                    <button class="btn btn-petit btn-danger" name="action" value="suspendre">Suspendre l'utilisateur</button>
                <?php endif; ?>
                <?php if ($s['id_trajet_cible'] && in_array($s['t_statut'], ['ouvert', 'complet'], true)): ?>
                    <button class="btn btn-petit btn-danger" name="action" value="annuler_trajet">Annuler le trajet</button>
                <?php endif; ?>
            <?php else: ?>
                <button class="btn btn-petit btn-secondaire" name="action" value="rouvrir">Rouvrir</button>
            <?php endif; ?>
        </form>
    </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
