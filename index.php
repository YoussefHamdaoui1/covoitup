<?php
require_once __DIR__ . '/includes/functions.php';
$titre = 'Accueil';

$st = db()->prepare(SQL_TRAJETS . " WHERE t.statut = 'ouvert' AND t.date_heure_depart > ?" . sql_visibilite_trajets() . "
                                    ORDER BY t.date_heure_depart LIMIT 6");
$st->execute([maintenant()]);
$prochains = $st->fetchAll();

$stats = db()->query("SELECT
    (SELECT COUNT(*) FROM utilisateur WHERE role = 'user') AS membres,
    (SELECT COUNT(*) FROM trajet) AS trajets,
    (SELECT COALESCE(SUM(nb_places), 0) FROM reservation WHERE statut IN ('confirmee', 'terminee')) AS places")->fetch();

$pageClasse = 'page-accueil';
require __DIR__ . '/includes/header.php';
$moi = utilisateur();
?>
<section class="hero">
    <svg class="hero-route" viewBox="0 0 620 320" fill="none" aria-hidden="true">
        <path d="M-20 300 C 120 300, 160 170, 300 170 S 480 40, 640 30" stroke="rgba(255,255,255,.18)" stroke-width="26" stroke-linecap="round"/>
        <path class="trace" d="M-20 300 C 120 300, 160 170, 300 170 S 480 40, 640 30" stroke="rgba(255,255,255,.75)" stroke-width="3" stroke-linecap="round"/>
        <circle cx="300" cy="170" r="9" fill="#fff"/><circle cx="300" cy="170" r="20" stroke="rgba(255,255,255,.4)" stroke-width="2"/>
    </svg>

    <div class="hero-texte">
        <span class="hero-etiquette"><b>Nouveau</b> Le mode <?= icone('fleur', 14) ?> Entre Elles est disponible</span>
        <h1>Partagez la route,<br><span class="accent">divisez les frais.</span></h1>
        <p>Trouvez un trajet en covoiturage partout au Maroc, ou proposez les places libres de votre voiture.
           Moins de dépenses, moins de bouchons, moins de pollution.</p>
        <div class="hero-confiance">
            <span><?= icone('bouclier', 17) ?> Conducteurs notés</span>
            <span><?= icone('portefeuille', 17) ?> Prix fixés à l'avance</span>
            <span><?= icone('eclair', 17) ?> Réservation en 1 clic</span>
        </div>
    </div>

    <form class="recherche-carte" action="<?= url('trajets/rechercher.php') ?>" method="get">
        <h2><?= icone('recherche', 20) ?> Où allez-vous ?</h2>
        <label>Départ
            <span class="champ-icone"><?= icone('repere', 17) ?><input name="depart" list="villes" placeholder="Ex. El Jadida" required></span>
        </label>
        <label>Arrivée
            <span class="champ-icone"><?= icone('drapeau', 17) ?><input name="arrivee" list="villes" placeholder="Ex. Casablanca" required></span>
        </label>
        <label>Date
            <span class="champ-icone"><?= icone('calendrier', 17) ?><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></span>
        </label>
        <button class="btn btn-large" type="submit"><?= icone('recherche', 18) ?> Rechercher un trajet</button>
        <?= liste_villes() ?>
    </form>
</section>

<section class="chiffres reveler">
    <div><span class="ico-boite"><?= icone('utilisateurs', 22) ?></span>
        <div><strong data-compteur="<?= (int) $stats['membres'] ?>"><?= (int) $stats['membres'] ?></strong><span>membres inscrits</span></div></div>
    <div><span class="ico-boite"><?= icone('route', 22) ?></span>
        <div><strong data-compteur="<?= (int) $stats['trajets'] ?>"><?= (int) $stats['trajets'] ?></strong><span>trajets publiés</span></div></div>
    <div><span class="ico-boite"><?= icone('billet', 22) ?></span>
        <div><strong data-compteur="<?= (int) $stats['places'] ?>"><?= (int) $stats['places'] ?></strong><span>places partagées</span></div></div>
</section>

<section class="reveler">
    <div class="titre-section">
        <div><span class="surtitre">À ne pas manquer</span><h2>Prochains départs</h2></div>
        <a class="lien-fleche" href="<?= url('trajets/rechercher.php') ?>">Voir tous les trajets <?= icone('fleche', 16) ?></a>
    </div>
    <?php if ($prochains): ?>
        <div class="grille-trajets">
            <?php foreach ($prochains as $t) echo carte_trajet($t); ?>
        </div>
    <?php else: ?>
        <p class="vide-etat carte">Aucun trajet à venir pour le moment. <a href="<?= url('trajets/publier.php') ?>">Publiez le premier !</a></p>
    <?php endif; ?>
</section>

<section class="etapes reveler">
    <div class="titre-section"><div><span class="surtitre">Simple et rapide</span><h2>Comment ça marche ?</h2></div></div>
    <div class="grille-3">
        <div class="etape"><span class="num">01</span><span class="ico-boite"><?= icone('recherche', 22) ?></span><h3>Recherchez</h3>
            <p>Indiquez votre ville de départ, d'arrivée et la date du voyage.</p></div>
        <div class="etape"><span class="num">02</span><span class="ico-boite"><?= icone('billet', 22) ?></span><h3>Réservez</h3>
            <p>Choisissez un conducteur bien noté et demandez vos places en un clic.</p></div>
        <div class="etape"><span class="num">03</span><span class="ico-boite"><?= icone('voiture', 22) ?></span><h3>Voyagez</h3>
            <p>Le conducteur confirme, vous partez ensemble, puis vous laissez un avis.</p></div>
    </div>
</section>

<?php if (!$moi || est_femme($moi)): // la présentation du mode ne concerne pas les hommes connectés ?>
<section class="carte carte-elles promo-elles reveler">
    <div>
        <h2><?= icone('fleur', 26) ?> Nouveau : le mode Entre Elles</h2>
        <p>Voyagez sereinement entre femmes : une conductrice, uniquement des passagères.
           Activez le mode en un clic et ne voyez plus que ces trajets.</p>
    </div>
    <?php if (!$moi): ?>
        <a class="btn btn-elles" href="<?= url('auth/inscription.php') ?>">Je m'inscris <?= icone('fleche', 16) ?></a>
    <?php elseif (est_femme($moi) && !mode_entre_elles()): ?>
        <form method="post" action="<?= url('profil/entre_elles.php') ?>">
            <?= csrf_champ() ?>
            <input type="hidden" name="actif" value="1"><input type="hidden" name="retour" value="index.php">
            <button class="btn btn-elles" type="submit">Activer le mode <?= icone('fleche', 16) ?></button>
        </form>
    <?php elseif (mode_entre_elles()): ?>
        <a class="btn btn-elles" href="<?= url('trajets/publier.php') ?>"><?= icone('plus', 16) ?> Publier un trajet Entre Elles</a>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="reveler">
    <div class="titre-section"><div><span class="surtitre">Pourquoi CovoitUp ?</span><h2>Bon pour vous, bon pour la planète</h2></div></div>
    <div class="avantages grille-3">
        <div><span class="ico-boite"><?= icone('portefeuille', 22) ?></span><h3>Moins cher</h3><p>Les frais d'essence et de péage sont partagés entre passagers.</p></div>
        <div><span class="ico-boite"><?= icone('horloge', 22) ?></span><h3>Moins de bouchons</h3><p>Plus de personnes par voiture, moins de voitures sur la route.</p></div>
        <div><span class="ico-boite"><?= icone('feuille', 22) ?></span><h3>Moins de pollution</h3><p>Chaque place partagée réduit les émissions de CO₂.</p></div>
    </div>
</section>

<section class="bandeau-cta reveler">
    <div>
        <h2>Vous avez des places libres ?</h2>
        <p>Publiez votre trajet en 2 minutes et rentabilisez chaque kilomètre.</p>
    </div>
    <a class="btn btn-blanc btn-large" href="<?= url('trajets/publier.php') ?>"><?= icone('plus', 18) ?> Proposer un trajet</a>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
