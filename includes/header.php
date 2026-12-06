<?php
/**
 * En-tête commun : <head>, barre de navigation, messages flash.
 * Variables attendues avant l'inclusion : $titre (titre de la page)
 * Variable optionnelle : $pageClasse (classe ajoutée au <body>, ex. "page-accueil")
 */
$u = utilisateur();
$nbNotifs = $u ? nb_notifications_non_lues((int) $u['id']) : 0;
function actif(string $morceau): string
{
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', $morceau) !== false ? ' class="actif"' : '';
}
/** Thèmes de couleur proposés dans le sélecteur (clé => [nom, couleur A, couleur B]) */
$palettes = [
    'emeraude'  => ['Émeraude', '#059669', '#14b8a6'],
    'ocean'     => ['Océan', '#2563eb', '#06b6d4'],
    'amethyste' => ['Améthyste', '#7c3aed', '#c026d3'],
    'sahara'    => ['Sahara', '#ea580c', '#f59e0b'],
    'ardoise'   => ['Ardoise', '#334155', '#64748b'],
];
?>
<!DOCTYPE html>
<html lang="fr" data-palette="emeraude">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'CovoitUp') ?> · CovoitUp</title>
    <meta name="description" content="CovoitUp : covoiturage partout au Maroc. Partagez la route, divisez les frais.">
    <link rel="icon" href="<?= url('assets/img/logo.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=4">
    <script>
        // Applique le thème (clair/sombre) et la palette avant l'affichage pour éviter un flash
        try {
            var r = document.documentElement, t = localStorage.getItem('theme'), p = localStorage.getItem('palette');
            if (t === 'sombre' || (!t && matchMedia('(prefers-color-scheme: dark)').matches)) r.dataset.theme = 'sombre';
            if (p) r.dataset.palette = p;
        } catch (e) {}
    </script>
</head>
<body class="<?= e($pageClasse ?? '') ?>">
<a class="lien-evitement" href="#contenu">Aller au contenu</a>
<header class="entete">
    <div class="conteneur entete-contenu">
        <a class="logo" href="<?= url('index.php') ?>" aria-label="CovoitUp, accueil">
            <?= logo_svg(36) ?>
            <span class="logo-texte">Covoit<strong>Up</strong></span>
        </a>

        <nav class="nav" id="nav" aria-label="Navigation principale">
            <a href="<?= url('trajets/rechercher.php') ?>"<?= actif('rechercher') ?>><?= icone('recherche') ?> Rechercher</a>
            <?php if ($u): ?>
                <a href="<?= url('reservations/mes_reservations.php') ?>"<?= actif('mes_reservations') ?>><?= icone('billet') ?> Réservations</a>
                <a href="<?= url('trajets/mes_trajets.php') ?>"<?= actif('mes_trajets') ?>><?= icone('route') ?> Mes trajets</a>
                <?php if (est_admin()): ?>
                    <a href="<?= url('admin/dashboard.php') ?>"<?= actif('/admin/') ?>><?= icone('bouclier') ?> Admin</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

        <div class="entete-actions">
            <?php if ($u && est_femme($u)): ?>
                <?php $modeElles = mode_entre_elles(); ?>
                <form method="post" action="<?= url('profil/entre_elles.php') ?>" class="form-elles">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="actif" value="<?= $modeElles ? '0' : '1' ?>">
                    <input type="hidden" name="retour" value="<?= e(ltrim(substr($_SERVER['REQUEST_URI'] ?? '', strlen(BASE_URL)), '/')) ?>">
                    <button type="submit" class="interrupteur-elles<?= $modeElles ? ' actif' : '' ?>" aria-pressed="<?= $modeElles ? 'true' : 'false' ?>"
                            title="<?= $modeElles ? 'Désactiver' : 'Activer' ?> le mode Entre Elles (conductrice et passagères uniquement)">
                        <span class="interrupteur-piste"><span class="interrupteur-bille"></span></span>
                        <span><?= icone('fleur', 16) ?> Entre Elles</span>
                    </button>
                </form>
            <?php endif; ?>

            <!-- Sélecteur de thème : palette de couleurs + clair/sombre -->
            <details class="menu-theme" id="menuTheme">
                <summary class="btn-icone" title="Personnaliser l'apparence" aria-label="Personnaliser l'apparence"><?= icone('palette', 19) ?></summary>
                <div class="popover popover-theme">
                    <p class="popover-titre">Apparence</p>
                    <div class="segment" role="group" aria-label="Mode d'affichage">
                        <button type="button" data-mode="clair"><?= icone('soleil', 16) ?> Clair</button>
                        <button type="button" data-mode="sombre"><?= icone('lune', 16) ?> Sombre</button>
                    </div>
                    <p class="popover-titre">Couleur du thème</p>
                    <div class="pastilles-palette">
                        <?php foreach ($palettes as $cle => [$nom, $a, $b]): ?>
                            <button type="button" class="pastille-palette" data-palette="<?= $cle ?>" title="<?= $nom ?>"
                                    style="--a: <?= $a ?>; --b: <?= $b ?>">
                                <span class="rond"></span><span class="nom"><?= $nom ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </details>

            <?php if ($u): ?>
                <a class="btn-icone cloche" href="<?= url('notifications/liste.php') ?>" title="Notifications" aria-label="Notifications<?= $nbNotifs ? " ($nbNotifs non lues)" : '' ?>">
                    <?= icone('cloche', 19) ?><?php if ($nbNotifs > 0): ?><span class="pastille"><?= $nbNotifs > 9 ? '9+' : $nbNotifs ?></span><?php endif; ?>
                </a>
                <a class="btn btn-petit btn-publier" href="<?= url('trajets/publier.php') ?>"><?= icone('plus', 16) ?> <span>Publier</span></a>
                <details class="menu-compte">
                    <summary aria-label="Mon compte"><?= avatar($u, 'xs') ?> <span class="menu-compte-nom"><?= e($u['prenom']) ?></span> <?= icone('chevron', 14) ?></summary>
                    <div class="popover menu-deroulant">
                        <div class="menu-entete">
                            <?= avatar($u) ?>
                            <div><strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong><small><?= e($u['email']) ?></small></div>
                        </div>
                        <a href="<?= url('profil/profil.php') ?>"><?= icone('utilisateur', 16) ?> Mon profil</a>
                        <a href="<?= url('vehicules/liste.php') ?>"><?= icone('voiture', 16) ?> Mes véhicules</a>
                        <a href="<?= url('reservations/gerer.php') ?>"><?= icone('boite', 16) ?> Demandes reçues</a>
                        <a href="<?= url('profil/modifier_profil.php') ?>"><?= icone('reglages', 16) ?> Modifier mon profil</a>
                        <hr>
                        <a class="lien-danger" href="<?= url('auth/deconnexion.php') ?>"><?= icone('sortie', 16) ?> Se déconnecter</a>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn-fantome btn-petit cache-mobile" href="<?= url('auth/connexion.php') ?>">Connexion</a>
                <a class="btn btn-petit" href="<?= url('auth/inscription.php') ?>">Inscription <?= icone('fleche', 15) ?></a>
            <?php endif; ?>

            <button class="btn-icone burger" id="burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="nav"><?= icone('menu', 20) ?></button>
        </div>
    </div>
</header>

<?php $flashs = lire_flash(); ?>
<?php if ($flashs): ?>
<div class="toasts" role="status" aria-live="polite">
    <?php foreach ($flashs as $f): $type = in_array($f['type'], ['succes', 'erreur', 'info'], true) ? $f['type'] : 'info'; ?>
        <div class="toast toast-<?= e($type) ?>">
            <span class="toast-icone"><?= icone(['succes' => 'check', 'erreur' => 'alerte', 'info' => 'info'][$type], 18) ?></span>
            <p><?= e($f['message']) ?></p>
            <button type="button" class="toast-fermer" aria-label="Fermer"><?= icone('croix', 16) ?></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="conteneur principal" id="contenu">
<?php if ($u && est_femme($u) && mode_entre_elles()): ?>
    <div class="bandeau-elles"><?= icone('fleur', 16) ?> <strong>Mode Entre Elles activé</strong> · vous ne voyez que des trajets avec une conductrice et des passagères.</div>
<?php endif; ?>
