<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Mes véhicules';

$st = db()->prepare('SELECT * FROM vehicule WHERE id_conducteur = ? ORDER BY id');
$st->execute([$u['id']]);
$vehicules = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="titre-section">
    <h1>Mes véhicules</h1>
    <a class="btn" href="<?= url('vehicules/ajouter.php') ?>">+ Ajouter un véhicule</a>
</div>

<?php if (!$vehicules): ?>
    <div class="vide-etat carte">
        <p>Vous n'avez pas encore de véhicule.</p>
        <p class="muted">Ajoutez-en un pour pouvoir proposer des trajets.</p>
    </div>
<?php else: ?>
    <div class="grille-3">
        <?php foreach ($vehicules as $v): ?>
            <div class="carte vehicule">
                <div class="vehicule-icone"><?= icone('voiture', 34) ?></div>
                <h3><?= e($v['marque'] . ' ' . $v['modele']) ?></h3>
                <p class="muted"><?= e($v['couleur']) ?> · <?= (int) $v['nb_places'] ?> places</p>
                <p><span class="plaque"><?= e($v['immatriculation']) ?></span></p>
                <div class="actions">
                    <a class="btn btn-petit btn-secondaire" href="<?= url('vehicules/modifier.php?id=' . (int) $v['id']) ?>">Modifier</a>
                    <form method="post" action="<?= url('vehicules/supprimer.php') ?>" class="js-confirmer" data-message="Supprimer ce véhicule ?">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                        <button class="btn btn-petit btn-danger" type="submit">Supprimer</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
