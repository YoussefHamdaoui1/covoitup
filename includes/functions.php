<?php
/**
 * Fonctions communes à toutes les pages.
 */
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- Affichage ---------- */

/** Échappe une valeur pour l'afficher dans le HTML (protection XSS) */
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/** Construit une URL à partir de la racine de l'application */
function url(string $chemin = ''): string
{
    return BASE_URL . ltrim($chemin, '/');
}

function redirect(string $chemin): void
{
    header('Location: ' . url($chemin));
    exit;
}

/** Message affiché une seule fois en haut de la page suivante */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function lire_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

const JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août',
               'septembre', 'octobre', 'novembre', 'décembre'];

/** "mardi 25 novembre 2026" */
function date_fr(string $date, bool $avecJour = true): string
{
    $t = strtotime($date);
    $texte = date('j', $t) . ' ' . MOIS[date('n', $t) - 1] . ' ' . date('Y', $t);
    return $avecJour ? JOURS[date('w', $t)] . ' ' . $texte : $texte;
}

/** "mer. 25 nov." */
function date_courte(string $date): string
{
    $mois = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $t = strtotime($date);
    return mb_substr(JOURS[date('w', $t)], 0, 3) . '. ' . date('j', $t) . ' ' . $mois[date('n', $t) - 1];
}

/** "08h30" */
function heure_fr(string $date): string
{
    return date('H\hi', strtotime($date));
}

function prix(float $montant): string
{
    return number_format($montant, ($montant == floor($montant)) ? 0 : 2, ',', ' ') . ' DH';
}

/** Badge coloré pour un statut de réservation ou de trajet */
function badge_statut(string $statut): string
{
    $libelles = [
        'en_attente' => ['En attente', 'attente'],
        'confirmee'  => ['Confirmée', 'ok'],
        'refusee'    => ['Refusée', 'ko'],
        'annulee'    => ['Annulée', 'ko'],
        'terminee'   => ['Terminée', 'neutre'],
        'ouvert'     => ['Ouvert', 'ok'],
        'complet'    => ['Complet', 'attente'],
        'annule'     => ['Annulé', 'ko'],
        'termine'    => ['Terminé', 'neutre'],
        'actif'      => ['Actif', 'ok'],
        'suspendu'   => ['Suspendu', 'ko'],
        'traite'     => ['Traité', 'neutre'],
    ];
    [$texte, $classe] = $libelles[$statut] ?? [$statut, 'neutre'];
    return '<span class="badge badge-' . $classe . '">' . e($texte) . '</span>';
}

/** Photo de profil, ou cercle avec les initiales */
function avatar(array $u, string $taille = ''): string
{
    $classe = 'avatar' . ($taille ? ' avatar-' . $taille : '');
    if (!empty($u['photo']) && is_file(UPLOAD_DIR . $u['photo'])) {
        return '<img class="' . $classe . '" src="' . e(url('uploads/' . $u['photo'])) . '" alt="">';
    }
    $initiales = mb_strtoupper(mb_substr($u['prenom'] ?? '?', 0, 1) . mb_substr($u['nom'] ?? '', 0, 1));
    return '<span class="' . $classe . '">' . e($initiales) . '</span>';
}

function etoiles(?float $note): string
{
    if ($note === null) {
        return '<span class="etoiles muted">Pas encore d\'avis</span>';
    }
    $plein = (int) round($note);
    return '<span class="etoiles" title="' . number_format($note, 1, ',', '') . ' / 5">'
         . str_repeat('★', $plein) . '<span class="vide">' . str_repeat('★', 5 - $plein) . '</span>'
         . ' <small>' . number_format($note, 1, ',', '') . '</small></span>';
}

/* ---------- Sécurité ---------- */

/** Jeton anti-CSRF à placer dans chaque formulaire POST */
function csrf_champ(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function verifier_csrf(): void
{
    if (!isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(400);
        die('Requête invalide (jeton de sécurité manquant). Rechargez la page et réessayez.');
    }
}

/* ---------- Utilisateur connecté ---------- */

function utilisateur(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT * FROM utilisateur WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $u = $st->fetch() ?: null;
            // RG-12 : un compte suspendu est déconnecté immédiatement
            if ($u && $u['statut'] === 'suspendu') {
                $_SESSION = [];
                $u = null;
            }
        }
    }
    return $u;
}

function est_admin(): bool
{
    return (utilisateur()['role'] ?? '') === 'admin';
}

function exiger_connexion(): array
{
    $u = utilisateur();
    if (!$u) {
        flash('info', 'Connectez-vous pour accéder à cette page.');
        $_SESSION['retour'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('auth/connexion.php');
    }
    return $u;
}

function exiger_admin(): array
{
    $u = exiger_connexion();
    if ($u['role'] !== 'admin') {
        flash('erreur', 'Accès réservé à l\'administrateur.');
        redirect('index.php');
    }
    return $u;
}

/* ---------- Métier ---------- */

function maintenant(): string
{
    return date('Y-m-d H:i:s');
}

/**
 * Met à jour automatiquement les statuts une fois la date du trajet passée :
 * trajet -> terminé, réservation confirmée -> terminée, demande en attente -> annulée.
 */
function maj_statuts(): void
{
    $now = maintenant();
    $pdo = db();
    $pdo->prepare("UPDATE reservation SET statut = 'terminee'
                   WHERE statut = 'confirmee'
                   AND id_trajet IN (SELECT id FROM trajet WHERE date_heure_depart < ? AND statut <> 'annule')")
        ->execute([$now]);
    $pdo->prepare("UPDATE reservation SET statut = 'annulee'
                   WHERE statut = 'en_attente'
                   AND id_trajet IN (SELECT id FROM trajet WHERE date_heure_depart < ?)")
        ->execute([$now]);
    $pdo->prepare("UPDATE trajet SET statut = 'termine'
                   WHERE date_heure_depart < ? AND statut IN ('ouvert', 'complet')")
        ->execute([$now]);
}

/** Envoie une notification interne à un utilisateur */
function notifier(int $idUtilisateur, string $message, ?string $lien = null): void
{
    db()->prepare('INSERT INTO notification (id_utilisateur, message, lien, lu, date_notification) VALUES (?, ?, ?, 0, ?)')
        ->execute([$idUtilisateur, $message, $lien, maintenant()]);
}

function nb_notifications_non_lues(int $idUtilisateur): int
{
    $st = db()->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND lu = 0');
    $st->execute([$idUtilisateur]);
    return (int) $st->fetchColumn();
}

/** RG-11 : note moyenne calculée à partir des avis reçus */
function note_moyenne(int $idUtilisateur): ?float
{
    $st = db()->prepare('SELECT AVG(note) FROM avis WHERE id_cible = ?');
    $st->execute([$idUtilisateur]);
    $moy = $st->fetchColumn();
    return $moy === null ? null : round((float) $moy, 1);
}

/** Nombre de trajets réalisés (comme conducteur ou comme passager) */
function nb_trajets_realises(int $idUtilisateur): int
{
    $st = db()->prepare("SELECT
        (SELECT COUNT(*) FROM trajet WHERE id_conducteur = ? AND statut = 'termine')
      + (SELECT COUNT(*) FROM reservation WHERE id_passager = ? AND statut = 'terminee')");
    $st->execute([$idUtilisateur, $idUtilisateur]);
    return (int) $st->fetchColumn();
}

/* ---------- Mode « Entre Elles » ----------
 * Une conductrice peut réserver son trajet aux femmes (trajet.entre_elles = 1).
 * Une membre peut activer le mode (utilisateur.mode_entre_elles = 1) : elle ne voit alors
 * que ces trajets, où conductrice et passagères sont toutes des femmes.
 * RG-13 : seule une femme peut publier un trajet Entre Elles.
 * RG-14 : seule une femme peut réserver un trajet Entre Elles.
 * RG-15 : mode activé -> recherche, accueil et profils n'affichent que les trajets Entre Elles.
 */

function est_femme(?array $u): bool
{
    return ($u['genre'] ?? null) === 'femme';
}

/** Le mode est-il activé pour l'utilisateur connecté ? */
function mode_entre_elles(): bool
{
    $u = utilisateur();
    return est_femme($u) && (int) $u['mode_entre_elles'] === 1;
}

/**
 * Condition SQL à ajouter aux listes de trajets (alias t) :
 *  - mode activé : uniquement les trajets Entre Elles ;
 *  - homme ou genre non renseigné connecté : on masque les trajets qu'il ne peut pas réserver ;
 *  - visiteur ou femme sans le mode : tous les trajets.
 */
function sql_visibilite_trajets(): string
{
    $u = utilisateur();
    if (mode_entre_elles()) {
        return ' AND t.entre_elles = 1';
    }
    if ($u && !est_femme($u) && !est_admin()) {
        return ' AND t.entre_elles = 0';
    }
    return '';
}

function badge_entre_elles(): string
{
    return '<span class="badge badge-elles" title="Conductrice et passagères uniquement">' . icone('fleur', 14) . ' Entre Elles</span>';
}

/**
 * Icône SVG en ligne (style trait, hérite de la couleur du texte).
 * Exemple : icone('recherche'), icone('voiture', 22)
 */
function icone(string $nom, int $taille = 18): string
{
    static $chemins = [
        'recherche'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'billet'      => '<path d="M3 9a3 3 0 0 0 0 6v3a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-3a3 3 0 0 0 0-6V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1z"/><path d="M13 5v2M13 17v2M13 11v2"/>',
        'route'       => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
        'voiture'     => '<path d="M19 17h2v-4l-2.2-5.2A2 2 0 0 0 17 6.5H7a2 2 0 0 0-1.8 1.3L3 13v4h2"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M9.5 17h5M3 13h18"/>',
        'cloche'      => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'bouclier'    => '<path d="M20 13c0 5-3.5 7.5-7.7 9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'utilisateur' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'utilisateurs'=> '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.1a4 4 0 0 1 0 7.8M22 21a7 7 0 0 0-4-6.3"/>',
        'reglages'    => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'sortie'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'lune'        => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9"/>',
        'soleil'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'palette'     => '<circle cx="13.5" cy="6.5" r="1.3"/><circle cx="17.5" cy="10.5" r="1.3"/><circle cx="8.5" cy="7.5" r="1.3"/><circle cx="6.5" cy="12.5" r="1.3"/><path d="M12 2a10 10 0 0 0 0 20 1.7 1.7 0 0 0 1.7-1.7c0-.4-.2-.8-.4-1.1-.3-.3-.4-.7-.4-1.1a1.7 1.7 0 0 1 1.7-1.7h2A5.6 5.6 0 0 0 22 10.8C22 6 17.5 2 12 2"/>',
        'menu'        => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'fleche'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'echange'     => '<path d="m16 3 4 4-4 4M20 7H4M8 21l-4-4 4-4M4 17h16"/>',
        'calendrier'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'repere'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
        'portefeuille'=> '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'feuille'     => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10"/><path d="M2 21c0-3 1.9-5.4 5.2-6.1A15 15 0 0 0 13 12"/>',
        'horloge'     => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'etoile'      => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'check'       => '<path d="M20 6 9 17l-5-5"/>',
        'fleur'       => '<circle cx="12" cy="12" r="3"/><path d="M12 9a3 3 0 1 1 3-3 3 3 0 1 1 3 3 3 3 0 1 1-3 3M12 15a3 3 0 1 1-3 3 3 3 0 1 1-3-3 3 3 0 1 1 3-3"/>',
        'boite'       => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1"/>',
        'graphique'   => '<path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-7"/>',
        'drapeau'     => '<path d="M4 22V4a1 1 0 0 1 .4-.8A6 6 0 0 1 8 2c3 0 5 2 8 2a6 6 0 0 0 3.6-1.2 1 1 0 0 1 1.4.9v9.5a1 1 0 0 1-.4.8A6 6 0 0 1 17 15c-3 0-5-2-8-2a6 6 0 0 0-5 2"/>',
        'croix'       => '<path d="M18 6 6 18M6 6l12 12"/>',
        'info'        => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'alerte'      => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0"/><path d="M12 9v4M12 17h.01"/>',
        'chevron'     => '<path d="m6 9 6 6 6-6"/>',
        'eclair'      => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'telephone'   => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2"/>',
        'email'       => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'cadenas'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    ];
    $d = $chemins[$nom] ?? $chemins['info'];
    return '<svg class="ico" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
         . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** Logo CovoitUp en SVG : la pastille suit le thème de couleur choisi */
function logo_svg(int $taille = 36): string
{
    return '<svg class="logo-marque" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 48 48" aria-hidden="true">'
         . '<defs><linearGradient id="lgLogo" x1="0" y1="0" x2="1" y2="1">'
         . '<stop offset="0" style="stop-color:var(--grad-a, #059669)"/><stop offset="1" style="stop-color:var(--grad-b, #14b8a6)"/>'
         . '</linearGradient></defs>'
         . '<rect width="48" height="48" rx="14" fill="url(#lgLogo)"/>'
         . '<path d="M13 35c0-9 4-11 11-11s11-2 11-11" fill="none" stroke="#fff" stroke-width="4.2" stroke-linecap="round"/>'
         . '<path d="M13 35c0-9 4-11 11-11s11-2 11-11" fill="none" stroke="url(#lgLogo)" stroke-width="1.2" stroke-linecap="round" stroke-dasharray="2.4 3.2"/>'
         . '<circle cx="13" cy="35" r="4.6" fill="#fff"/><circle cx="13" cy="35" r="2" fill="url(#lgLogo)"/>'
         . '<path d="M29 14.5 35 8.5l6 6" fill="none" stroke="#fff" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round"/>'
         . '</svg>';
}

/** Liste des villes marocaines proposées dans les formulaires */
const VILLES = ['Agadir', 'Al Hoceïma', 'Béni Mellal', 'Casablanca', 'Dakhla', 'El Jadida', 'Errachidia',
    'Essaouira', 'Fès', 'Ifrane', 'Kénitra', 'Khouribga', 'Laâyoune', 'Larache', 'Marrakech', 'Meknès',
    'Mohammedia', 'Nador', 'Ouarzazate', 'Oujda', 'Rabat', 'Safi', 'Salé', 'Settat', 'Tanger', 'Taza',
    'Tétouan'];

/** Ville sans accents ni majuscules, pour comparer deux saisies (« FES », « fès » → « fes ») */
function cle_ville(string $ville): string
{
    $s = strtr(mb_strtolower(trim($ville)), [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', '-' => ' ',
    ]);
    return preg_replace('/\s+/', ' ', $s);
}

/** RG-17 : renvoie le nom officiel de la ville (liste VILLES), ou null si elle n'est pas dans la liste */
function ville_officielle(string $saisie): ?string
{
    $cle = cle_ville($saisie);
    foreach (VILLES as $v) {
        if (cle_ville($v) === $cle) return $v;
    }
    return null;
}

function liste_villes(): string
{
    $html = '<datalist id="villes">';
    foreach (VILLES as $v) {
        $html .= '<option value="' . e($v) . '">';
    }
    return $html . '</datalist>';
}

/** Requête de base pour afficher des trajets avec leur conducteur et leur véhicule */
const SQL_TRAJETS = "SELECT t.*, u.prenom, u.nom, u.photo, v.marque, v.modele, v.couleur
    FROM trajet t
    JOIN utilisateur u ON u.id = t.id_conducteur
    LEFT JOIN vehicule v ON v.id = t.id_vehicule";

/** Carte d'un trajet (accueil et résultats de recherche) */
function carte_trajet(array $t): string
{
    $note = note_moyenne((int) $t['id_conducteur']);
    $places = (int) $t['places_disponibles'];
    ob_start(); ?>
    <a class="carte-trajet" href="<?= url('trajets/detail.php?id=' . (int) $t['id']) ?>"
       data-prix="<?= (float) $t['prix_par_passager'] ?>" data-heure="<?= e(substr($t['date_heure_depart'], 11, 5)) ?>"
       data-date="<?= e($t['date_heure_depart']) ?>" data-places="<?= $places ?>" data-elles="<?= (int) ($t['entre_elles'] ?? 0) ?>">
        <div class="trajet-horaire">
            <span class="heure"><?= heure_fr($t['date_heure_depart']) ?></span>
            <span class="date-courte"><?= e(date_courte($t['date_heure_depart'])) ?></span>
        </div>
        <div class="trajet-villes">
            <span class="ville"><?= e($t['ville_depart']) ?></span>
            <span class="fleche" aria-hidden="true"></span>
            <span class="ville"><?= e($t['ville_arrivee']) ?></span>
        </div>
        <div class="trajet-prix"><?= prix((float) $t['prix_par_passager']) ?></div>
        <?php if (!empty($t['entre_elles'])): ?><div class="trajet-elles"><?= badge_entre_elles() ?></div><?php endif; ?>
        <div class="trajet-bas">
            <span class="conducteur"><?= avatar($t, 'xs') ?> <?= e($t['prenom']) ?> <?= etoiles($note) ?></span>
            <span class="places <?= $places === 0 ? 'complet' : '' ?>">
                <?= $places === 0 ? 'Complet' : $places . ' place' . ($places > 1 ? 's' : '') ?>
            </span>
        </div>
    </a>
    <?php
    return ob_get_clean();
}

/** RG-19 : lance maj_statuts() au plus une fois par minute et par session, au lieu de 3 requêtes à chaque page */
function maj_statuts_si_besoin(): void
{
    if (time() - (int) ($_SESSION['maj_statuts'] ?? 0) >= 60) {
        maj_statuts();
        $_SESSION['maj_statuts'] = time();
    }
}

maj_statuts_si_besoin();
