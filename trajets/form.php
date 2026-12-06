<?php
/**
 * Formulaire partagé par publier.php et modifier.php.
 * $trajet = null pour une publication, sinon le trajet à modifier.
 */
if (!defined('BASE_URL')) { http_response_code(404); exit; }
$titre = $trajet ? 'Modifier un trajet' : 'Publier un trajet';
$erreurs = [];

$st = db()->prepare('SELECT * FROM vehicule WHERE id_conducteur = ? ORDER BY id');
$st->execute([$u['id']]);
$vehicules = $st->fetchAll();

// RG-02 : il faut au moins un véhicule pour publier un trajet
if (!$vehicules) {
    flash('info', 'Ajoutez d\'abord un véhicule pour pouvoir publier un trajet.');
    redirect('vehicules/ajouter.php?retour=1');
}

// Places déjà confirmées (en cas de modification)
$placesReservees = 0;
if ($trajet) {
    $st = db()->prepare("SELECT COALESCE(SUM(nb_places), 0) FROM reservation WHERE id_trajet = ? AND statut = 'confirmee'");
    $st->execute([$trajet['id']]);
    $placesReservees = (int) $st->fetchColumn();
}

$v = $trajet ? [
    'ville_depart' => $trajet['ville_depart'], 'ville_arrivee' => $trajet['ville_arrivee'],
    'date' => substr($trajet['date_heure_depart'], 0, 10), 'heure' => substr($trajet['date_heure_depart'], 11, 5),
    'nb_places' => $trajet['nb_places_total'], 'prix' => (float) $trajet['prix_par_passager'],
    'id_vehicule' => $trajet['id_vehicule'], 'description' => $trajet['description'],
    'entre_elles' => (int) $trajet['entre_elles'],
] : [
    'ville_depart' => '', 'ville_arrivee' => '', 'date' => date('Y-m-d', strtotime('+1 day')), 'heure' => '08:00',
    'nb_places' => 3, 'prix' => '', 'id_vehicule' => $vehicules[0]['id'], 'description' => '',
    // Une conductrice en mode Entre Elles publie par défaut un trajet Entre Elles
    'entre_elles' => mode_entre_elles() ? 1 : 0,
];
$peutEntreElles = est_femme($u);   // RG-13

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    foreach (['ville_depart', 'ville_arrivee', 'date', 'heure', 'description'] as $c) {
        $v[$c] = trim($_POST[$c] ?? '');
    }
    $v['nb_places'] = (int) ($_POST['nb_places'] ?? 0);
    $v['prix'] = (float) str_replace(',', '.', $_POST['prix'] ?? '0');
    $v['id_vehicule'] = (int) ($_POST['id_vehicule'] ?? 0);
    $v['entre_elles'] = !empty($_POST['entre_elles']) ? 1 : 0;

    $vehiculeChoisi = null;
    foreach ($vehicules as $veh) {
        if ((int) $veh['id'] === $v['id_vehicule']) $vehiculeChoisi = $veh;
    }
    $dateHeure = $v['date'] . ' ' . $v['heure'] . ':00';

    if ($v['ville_depart'] === '' || $v['ville_arrivee'] === '') {
        $erreurs[] = 'Les villes de départ et d\'arrivée sont obligatoires.';
    } elseif (!($vd = ville_officielle($v['ville_depart'])) || !($va = ville_officielle($v['ville_arrivee']))) {
        $erreurs[] = 'Choisissez les villes dans la liste proposée.';                            // RG-17
    } elseif ($vd === $va) {
        $erreurs[] = 'La ville d\'arrivée doit être différente de la ville de départ.';          // RG-05
    } else {
        $v['ville_depart'] = $vd;                                                                // saisie normalisée (RG-17)
        $v['ville_arrivee'] = $va;
    }
    if (!strtotime($dateHeure) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['date']) || !preg_match('/^\d{2}:\d{2}$/', $v['heure'])) {
        $erreurs[] = 'Date ou heure invalide.';
    } elseif (strtotime($dateHeure) <= time()) {
        $erreurs[] = 'La date de départ doit être dans le futur.';                              // RG-04
    }
    if (!$vehiculeChoisi) {
        $erreurs[] = 'Choisissez un de vos véhicules.';
    } elseif ($v['nb_places'] < 1 || $v['nb_places'] > $vehiculeChoisi['nb_places'] - 1) {
        $erreurs[] = 'Ce véhicule permet au maximum ' . ($vehiculeChoisi['nb_places'] - 1) . ' passager(s).'; // RG-03
    }
    if ($v['nb_places'] < $placesReservees) {
        $erreurs[] = $placesReservees . ' place(s) sont déjà confirmées : impossible de descendre en dessous.';
    }
    if ($v['prix'] < 0 || $v['prix'] > 2000) {
        $erreurs[] = 'Le prix par passager doit être compris entre 0 et 2000 DH.';
    }
    if ($v['entre_elles'] && !$peutEntreElles) {                                               // RG-13
        $erreurs[] = 'Seule une conductrice peut publier un trajet Entre Elles.';
    }
    // Passer un trajet existant en Entre Elles : impossible si un homme a déjà réservé
    if ($trajet && $v['entre_elles'] && !(int) $trajet['entre_elles']) {
        $st = db()->prepare("SELECT COUNT(*) FROM reservation r JOIN utilisateur p ON p.id = r.id_passager
                             WHERE r.id_trajet = ? AND r.statut IN ('en_attente', 'confirmee') AND (p.genre IS NULL OR p.genre <> 'femme')");
        $st->execute([$trajet['id']]);
        if ($st->fetchColumn() > 0) {
            $erreurs[] = 'Des passagers hommes ont déjà réservé ce trajet : il ne peut pas devenir Entre Elles.';
        }
    }

    if (!$erreurs) {
        $dispo = $v['nb_places'] - $placesReservees;
        $statut = $dispo > 0 ? 'ouvert' : 'complet';
        if ($trajet) {
            db()->prepare('UPDATE trajet SET ville_depart = ?, ville_arrivee = ?, date_heure_depart = ?, nb_places_total = ?,
                           places_disponibles = ?, prix_par_passager = ?, description = ?, id_vehicule = ?, statut = ?, entre_elles = ?
                           WHERE id = ? AND id_conducteur = ?')
                ->execute([$v['ville_depart'], $v['ville_arrivee'], $dateHeure, $v['nb_places'], $dispo, $v['prix'],
                           $v['description'] ?: null, $v['id_vehicule'], $statut, $v['entre_elles'], $trajet['id'], $u['id']]);
            // Les passagers sont prévenus de la modification
            $st = db()->prepare("SELECT DISTINCT id_passager FROM reservation WHERE id_trajet = ? AND statut IN ('confirmee', 'en_attente')");
            $st->execute([$trajet['id']]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $idP) {
                notifier((int) $idP, 'Le trajet ' . $v['ville_depart'] . ' → ' . $v['ville_arrivee'] . ' a été modifié par le conducteur.',
                         'trajets/detail.php?id=' . $trajet['id']);
            }
            flash('succes', 'Trajet modifié.');
            $id = $trajet['id'];
        } else {
            db()->prepare('INSERT INTO trajet (ville_depart, ville_arrivee, date_heure_depart, nb_places_total, places_disponibles,
                           prix_par_passager, description, statut, entre_elles, id_conducteur, id_vehicule, date_publication)
                           VALUES (?, ?, ?, ?, ?, ?, ?, \'ouvert\', ?, ?, ?, ?)')
                ->execute([$v['ville_depart'], $v['ville_arrivee'], $dateHeure, $v['nb_places'], $v['nb_places'], $v['prix'],
                           $v['description'] ?: null, $v['entre_elles'], $u['id'], $v['id_vehicule'], maintenant()]);
            $id = db()->lastInsertId();
            flash('succes', 'Trajet publié ! Les passagers peuvent maintenant réserver.');
        }
        redirect('trajets/detail.php?id=' . $id);
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="carte formulaire-moyen">
    <h1><?= e($titre) ?></h1>
    <?php if ($erreurs): ?>
        <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" class="form js-valider" novalidate>
        <?= csrf_champ() ?>
        <div class="ligne-2">
            <label>Ville de départ <input name="ville_depart" list="villes" value="<?= e($v['ville_depart']) ?>" required></label>
            <label>Ville d'arrivée <input name="ville_arrivee" list="villes" value="<?= e($v['ville_arrivee']) ?>" data-different="ville_depart" required></label>
        </div>
        <?= liste_villes() ?>
        <div class="ligne-2">
            <label>Date <input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>" required></label>
            <label>Heure de départ <input type="time" name="heure" value="<?= e($v['heure']) ?>" required></label>
        </div>
        <label>Véhicule
            <select name="id_vehicule" id="choixVehicule" required>
                <?php foreach ($vehicules as $veh): ?>
                    <option value="<?= (int) $veh['id'] ?>" data-places="<?= (int) $veh['nb_places'] - 1 ?>"
                        <?= (int) $veh['id'] === (int) $v['id_vehicule'] ? 'selected' : '' ?>>
                        <?= e($veh['marque'] . ' ' . $veh['modele'] . ' (' . $veh['immatriculation'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="ligne-2">
            <label>Places proposées <input type="number" name="nb_places" id="nbPlaces" min="<?= max(1, $placesReservees) ?>" max="8" value="<?= (int) $v['nb_places'] ?>" required></label>
            <label>Prix par passager (DH) <input type="number" name="prix" min="0" max="2000" step="5" value="<?= e($v['prix']) ?>" required></label>
        </div>
        <?php if ($placesReservees): ?>
            <p class="muted"><?= $placesReservees ?> place(s) déjà confirmée(s) sur ce trajet.</p>
        <?php endif; ?>
        <label>Description (facultatif)
            <textarea name="description" rows="3" maxlength="500" placeholder="Point de rendez-vous, bagages, pauses…"><?= e($v['description']) ?></textarea>
        </label>
        <?php if ($peutEntreElles): ?>
            <label class="case carte-elles">
                <input type="checkbox" name="entre_elles" value="1" <?= $v['entre_elles'] ? 'checked' : '' ?>>
                <span><?= icone('fleur', 16) ?> <strong>Trajet Entre Elles</strong><br>
                    <small class="muted">Seules les passagères pourront voir et réserver ce trajet.</small></span>
            </label>
        <?php endif; ?>
        <div class="actions">
            <button class="btn btn-large" type="submit"><?= $trajet ? 'Enregistrer les modifications' : 'Publier le trajet' ?></button>
            <a class="btn btn-secondaire" href="<?= url('trajets/mes_trajets.php') ?>">Annuler</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
