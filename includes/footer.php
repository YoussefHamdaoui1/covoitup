</main>

<footer class="pied">
    <div class="conteneur pied-grille">
        <div class="pied-marque">
            <a class="logo" href="<?= url('index.php') ?>"><?= logo_svg(34) ?><span class="logo-texte">Covoit<strong>Up</strong></span></a>
            <p>La plateforme de covoiturage pensée pour le Maroc. Partagez la route, divisez les frais, voyagez en confiance.</p>
            <div class="pied-badges">
                <span><?= icone('bouclier', 15) ?> Profils vérifiés</span>
                <span><?= icone('feuille', 15) ?> Éco-responsable</span>
            </div>
        </div>
        <div>
            <h4>Voyager</h4>
            <a href="<?= url('trajets/rechercher.php') ?>">Rechercher un trajet</a>
            <a href="<?= url('trajets/publier.php') ?>">Proposer un trajet</a>
            <a href="<?= url('reservations/mes_reservations.php') ?>">Mes réservations</a>
        </div>
        <div>
            <h4>Mon compte</h4>
            <a href="<?= url('profil/profil.php') ?>">Mon profil</a>
            <a href="<?= url('vehicules/liste.php') ?>">Mes véhicules</a>
            <a href="<?= url('notifications/liste.php') ?>">Notifications</a>
        </div>
        <div>
            <h4>Trajets populaires</h4>
            <a href="<?= url('trajets/rechercher.php?depart=El+Jadida&arrivee=Casablanca') ?>">El Jadida → Casablanca</a>
            <a href="<?= url('trajets/rechercher.php?depart=Casablanca&arrivee=Rabat') ?>">Casablanca → Rabat</a>
            <a href="<?= url('trajets/rechercher.php?depart=Rabat&arrivee=F%C3%A8s') ?>">Rabat → Fès</a>
        </div>
    </div>
    <div class="conteneur pied-bas">
        <span>© <?= date('Y') ?> CovoitUp</span>    </div>
</footer>
<script src="<?= url('assets/js/main.js') ?>?v=3"></script>
</body>
</html>
