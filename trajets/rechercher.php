<?php
require_once __DIR__ . '/../includes/functions.php';
$titre = 'Rechercher un trajet';

$depart  = trim($_GET['depart'] ?? '');
$arrivee = trim($_GET['arrivee'] ?? '');
$date    = trim($_GET['date'] ?? '');
if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = '';
}

$conditions = ["t.statut IN ('ouvert', 'complet')", 't.date_heure_depart > ?'];
$params = [maintenant()];
// RG-17 : ville reconnue → comparaison exacte ; sinon recherche approchée (« Casa »)
if ($depart !== '') {
    if ($officielle = ville_officielle($depart)) {
        $depart = $officielle;
        $conditions[] = 't.ville_depart = ?';
        $params[] = $officielle;
    } else {
        $conditions[] = 't.ville_depart LIKE ?';
        $params[] = '%' . $depart . '%';
    }
}
if ($arrivee !== '') {
    if ($officielle = ville_officielle($arrivee)) {
        $arrivee = $officielle;
        $conditions[] = 't.ville_arrivee = ?';
        $params[] = $officielle;
    } else {
        $conditions[] = 't.ville_arrivee LIKE ?';
        $params[] = '%' . $arrivee . '%';
    }
}
// Mode Entre Elles (RG-15) : on ne montre que les trajets que la personne peut voir/réserver
$sqlBase = SQL_TRAJETS . ' WHERE ' . implode(' AND ', $conditions) . sql_visibilite_trajets();

$resultats = [];
$autresDates = [];
if ($date !== '') {
    // Trajets du jour demandé
    $st = db()->prepare($sqlBase . ' AND t.date_heure_depart >= ? AND t.date_heure_depart < ? ORDER BY t.date_heure_depart');
    $st->execute(array_merge($params, [$date . ' 00:00:00', date('Y-m-d', strtotime($date . ' +1 day')) . ' 00:00:00']));
    $resultats = $st->fetchAll();
    // Suggestions sur d'autres dates si rien ce jour-là
    if (!$resultats) {
        $st = db()->prepare($sqlBase . ' ORDER BY t.date_heure_depart LIMIT 6');
        $st->execute($params);
        $autresDates = $st->fetchAll();
    }
} else {
    $st = db()->prepare($sqlBase . ' ORDER BY t.date_heure_depart');
    $st->execute($params);
    $resultats = $st->fetchAll();
}

require __DIR__ . '/../includes/header.php';
?>
<h1>Rechercher un trajet</h1>

<form class="recherche-carte recherche-ligne" method="get">
    <label>Départ <input name="depart" list="villes" value="<?= e($depart) ?>" placeholder="Toutes les villes"></label>
    <button type="button" class="btn-inverser" id="inverser" title="Inverser départ et arrivée" aria-label="Inverser départ et arrivée"><?= icone('echange', 17) ?></button>
    <label>Arrivée <input name="arrivee" list="villes" value="<?= e($arrivee) ?>" placeholder="Toutes les villes"></label>
    <label>Date <input type="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>"></label>
    <button class="btn" type="submit">Rechercher</button>
    <?= liste_villes() ?>
</form>

<div class="resultats-grille">
    <aside class="carte filtres" id="filtres">
        <h3>Trier et filtrer</h3>
        <label>Trier par
            <select id="tri">
                <option value="date">Départ le plus tôt</option>
                <option value="prix">Prix le plus bas</option>
                <option value="places">Le plus de places</option>
            </select>
        </label>
        <label>Prix maximum : <strong id="prixMaxValeur">tous</strong>
            <input type="range" id="prixMax" min="0" max="300" step="10" value="300">
        </label>
        <label>Départ après
            <select id="heureMin">
                <option value="00:00">Toute la journée</option>
                <option value="06:00">06h00</option>
                <option value="12:00">12h00</option>
                <option value="18:00">18h00</option>
            </select>
        </label>
        <label class="case"><input type="checkbox" id="placesDispo"> Places disponibles uniquement</label>
        <?php if (est_femme(utilisateur()) && !mode_entre_elles()): ?>
            <label class="case"><input type="checkbox" id="ellesSeules"> <?= icone('fleur', 15) ?> Trajets Entre Elles uniquement</label>
        <?php elseif (mode_entre_elles()): ?>
            <p class="info-elles"><small><?= icone('fleur', 14) ?> Mode Entre Elles activé : seuls les trajets entre femmes sont affichés.</small></p>
        <?php endif; ?>
    </aside>

    <section>
        <p class="muted" id="compteur">
            <?= count($resultats) ?> trajet<?= count($resultats) > 1 ? 's' : '' ?>
            <?= $depart ? 'au départ de <strong>' . e($depart) . '</strong>' : '' ?>
            <?= $arrivee ? 'vers <strong>' . e($arrivee) . '</strong>' : '' ?>
            <?= $date ? 'le ' . e(date_fr($date)) : '' ?>
        </p>

        <div class="liste-trajets" id="listeTrajets">
            <?php foreach ($resultats as $t) echo carte_trajet($t); ?>
        </div>
        <p class="vide-etat carte" id="aucunFiltre" hidden>Aucun trajet ne correspond à ces filtres.</p>

        <?php if (!$resultats): ?>
            <div class="vide-etat carte">
                <p><?= icone('recherche', 18) ?> Aucun trajet trouvé<?= $date ? ' à cette date' : '' ?>.</p>
                <?php if ($autresDates): ?>
                    <p>Mais il y a des trajets à d'autres dates sur ce parcours :</p>
                <?php else: ?>
                    <p class="muted">Essayez une autre ville ou une autre date.</p>
                <?php endif; ?>
            </div>
            <?php if ($autresDates): ?>
                <div class="liste-trajets"><?php foreach ($autresDates as $t) echo carte_trajet($t); ?></div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
