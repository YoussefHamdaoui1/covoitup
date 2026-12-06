<?php
require_once __DIR__ . '/../includes/functions.php';
exiger_admin();
$titre = 'Tableau de bord';
$pdo = db();

$chiffres = $pdo->query("SELECT
    (SELECT COUNT(*) FROM utilisateur WHERE role = 'user') AS utilisateurs,
    (SELECT COUNT(*) FROM trajet) AS trajets,
    (SELECT COUNT(*) FROM trajet WHERE statut = 'ouvert') AS trajets_ouverts,
    (SELECT COUNT(*) FROM reservation) AS reservations,
    (SELECT COUNT(*) FROM signalement WHERE statut = 'ouvert') AS signalements,
    (SELECT COUNT(*) FROM trajet WHERE entre_elles = 1) AS trajets_elles,
    (SELECT COUNT(*) FROM utilisateur WHERE genre = 'femme' AND mode_entre_elles = 1) AS membres_elles,
    (SELECT COALESCE(SUM(r.nb_places * t.prix_par_passager), 0) FROM reservation r JOIN trajet t ON t.id = r.id_trajet
        WHERE r.statut IN ('confirmee', 'terminee')) AS volume")->fetch();

// Données des graphiques (dessinés en JavaScript)
$parStatut = $pdo->query('SELECT statut, COUNT(*) AS n FROM reservation GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
$libelles = ['en_attente' => 'En attente', 'confirmee' => 'Confirmées', 'refusee' => 'Refusées', 'annulee' => 'Annulées', 'terminee' => 'Terminées'];
$graphStatuts = [];
foreach ($libelles as $cle => $lib) {
    $graphStatuts[] = ['label' => $lib, 'valeur' => (int) ($parStatut[$cle] ?? 0)];
}

$graphTrajets = array_map(fn($r) => ['label' => $r['depart'] . ' → ' . $r['arrivee'], 'valeur' => (int) $r['n']],
    $pdo->query('SELECT ville_depart AS depart, ville_arrivee AS arrivee, COUNT(*) AS n FROM trajet
                 GROUP BY ville_depart, ville_arrivee ORDER BY n DESC, depart LIMIT 6')->fetchAll());

$graphVilles = array_map(fn($r) => ['label' => $r['ville'], 'valeur' => (int) $r['n']],
    $pdo->query('SELECT ville_depart AS ville, COUNT(*) AS n FROM trajet GROUP BY ville_depart ORDER BY n DESC, ville LIMIT 6')->fetchAll());

$derniers = $pdo->query('SELECT id, prenom, nom, email, date_inscription FROM utilisateur ORDER BY date_inscription DESC, id DESC LIMIT 5')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h1>Administration</h1>
<?php require __DIR__ . '/nav.php'; ?>

<div class="kpis">
    <div class="kpi"><span>Utilisateurs</span><strong><?= (int) $chiffres['utilisateurs'] ?></strong></div>
    <div class="kpi"><span>Trajets publiés</span><strong><?= (int) $chiffres['trajets'] ?></strong><small><?= (int) $chiffres['trajets_ouverts'] ?> ouverts</small></div>
    <a class="kpi" href="<?= url('admin/trajets.php?statut=entre_elles') ?>"><span><?= icone('fleur', 15) ?> Trajets Entre Elles</span><strong><?= (int) $chiffres['trajets_elles'] ?></strong>
        <small><?= (int) $chiffres['membres_elles'] ?> membre(s) en mode Entre Elles</small></a>
    <div class="kpi"><span>Réservations</span><strong><?= (int) $chiffres['reservations'] ?></strong></div>
    <div class="kpi"><span>Montant partagé</span><strong><?= prix((float) $chiffres['volume']) ?></strong><small>réservations confirmées</small></div>
    <a class="kpi <?= $chiffres['signalements'] ? 'kpi-alerte' : '' ?>" href="<?= url('admin/signalements.php') ?>">
        <span>Signalements ouverts</span><strong><?= (int) $chiffres['signalements'] ?></strong></a>
</div>

<div class="grille-2">
    <section class="carte">
        <h2>Réservations par statut</h2>
        <div class="graphique" data-graphique='<?= e(json_encode($graphStatuts)) ?>'></div>
    </section>
    <section class="carte">
        <h2>Trajets les plus proposés</h2>
        <div class="graphique" data-graphique='<?= e(json_encode($graphTrajets)) ?>'></div>
    </section>
    <section class="carte">
        <h2>Villes de départ</h2>
        <div class="graphique" data-graphique='<?= e(json_encode($graphVilles)) ?>'></div>
    </section>
    <section class="carte">
        <h2>Derniers inscrits</h2>
        <ul class="liste-simple">
            <?php foreach ($derniers as $d): ?>
                <li><a href="<?= url('profil/profil.php?id=' . (int) $d['id']) ?>"><?= e($d['prenom'] . ' ' . $d['nom']) ?></a>
                    <small class="muted"><?= e($d['email']) ?> · <?= e(date_fr($d['date_inscription'], false)) ?></small></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
