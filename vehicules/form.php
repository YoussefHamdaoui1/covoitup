<?php
/**
 * Formulaire partagé par ajouter.php et modifier.php.
 * $vehicule = null pour un ajout, sinon le véhicule à modifier.
 */
if (!defined('BASE_URL')) { http_response_code(404); exit; }
$titre = $vehicule ? 'Modifier un véhicule' : 'Ajouter un véhicule';
$erreurs = [];
$v = $vehicule ?: ['marque' => '', 'modele' => '', 'couleur' => '', 'nb_places' => 5, 'immatriculation' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    foreach (['marque', 'modele', 'couleur', 'immatriculation'] as $c) {
        $v[$c] = trim($_POST[$c] ?? '');
    }
    $v['immatriculation'] = mb_strtoupper($v['immatriculation']);
    $v['nb_places'] = (int) ($_POST['nb_places'] ?? 0);

    if ($v['marque'] === '' || $v['modele'] === '' || $v['couleur'] === '') {
        $erreurs[] = 'Marque, modèle et couleur sont obligatoires.';
    }
    if ($v['nb_places'] < 2 || $v['nb_places'] > 9) {
        $erreurs[] = 'Le nombre de places doit être entre 2 et 9 (conducteur compris).';
    }
    if (!preg_match('/^[0-9]{1,6}-[A-Z\x{0600}-\x{06FF}]{1,2}-[0-9]{1,2}$/u', $v['immatriculation'])) {
        $erreurs[] = 'Immatriculation invalide (format marocain, ex. 12345-A-6).';
    }
    $st = db()->prepare('SELECT id FROM vehicule WHERE immatriculation = ? AND id <> ?');
    $st->execute([$v['immatriculation'], $vehicule['id'] ?? 0]);
    if ($st->fetch()) {
        $erreurs[] = 'Ce véhicule est déjà enregistré.';
    }

    if (!$erreurs) {
        if ($vehicule) {
            db()->prepare('UPDATE vehicule SET marque = ?, modele = ?, couleur = ?, nb_places = ?, immatriculation = ? WHERE id = ? AND id_conducteur = ?')
                ->execute([$v['marque'], $v['modele'], $v['couleur'], $v['nb_places'], $v['immatriculation'], $vehicule['id'], $u['id']]);
            flash('succes', 'Véhicule modifié.');
        } else {
            db()->prepare('INSERT INTO vehicule (marque, modele, couleur, nb_places, immatriculation, id_conducteur) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$v['marque'], $v['modele'], $v['couleur'], $v['nb_places'], $v['immatriculation'], $u['id']]);
            flash('succes', 'Véhicule ajouté. Vous pouvez maintenant publier un trajet.');
        }
        redirect(isset($_GET['retour']) ? 'trajets/publier.php' : 'vehicules/liste.php');
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="carte formulaire-etroit">
    <h1><?= e($titre) ?></h1>
    <?php if ($erreurs): ?>
        <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="form js-valider" novalidate>
        <?= csrf_champ() ?>
        <div class="ligne-2">
            <label>Marque <input name="marque" value="<?= e($v['marque']) ?>" placeholder="Dacia" required></label>
            <label>Modèle <input name="modele" value="<?= e($v['modele']) ?>" placeholder="Logan" required></label>
        </div>
        <div class="ligne-2">
            <label>Couleur <input name="couleur" value="<?= e($v['couleur']) ?>" placeholder="Gris" required></label>
            <label>Nombre de places (conducteur compris)
                <input type="number" name="nb_places" min="2" max="9" value="<?= (int) $v['nb_places'] ?>" required></label>
        </div>
        <label>Immatriculation <input name="immatriculation" value="<?= e($v['immatriculation']) ?>" placeholder="12345-A-6" required></label>
        <div class="actions">
            <button class="btn" type="submit"><?= $vehicule ? 'Enregistrer' : 'Ajouter le véhicule' ?></button>
            <a class="btn btn-secondaire" href="<?= url('vehicules/liste.php') ?>">Annuler</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
