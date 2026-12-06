<?php
require_once __DIR__ . '/../includes/functions.php';
$titre = 'Inscription';

if (utilisateur()) {
    redirect('index.php');
}

$erreurs = [];
$v = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    foreach ($v as $champ => $_) {
        $v[$champ] = trim($_POST[$champ] ?? '');
    }
    $mdp  = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['confirmation'] ?? '';
    $genre = $_POST['genre'] ?? '';
    // Le mode Entre Elles ne peut être activé que par une femme
    $modeElles = ($genre === 'femme' && !empty($_POST['mode_entre_elles'])) ? 1 : 0;

    if (!in_array($genre, ['femme', 'homme'], true)) {
        $erreurs[] = 'Indiquez si vous êtes une femme ou un homme.';
    }

    if ($v['nom'] === '' || $v['prenom'] === '') {
        $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Adresse email invalide.';
    }
    if (!preg_match('/^(\+212|0)[5-7][0-9]{8}$/', str_replace(' ', '', $v['telephone']))) {
        $erreurs[] = 'Numéro de téléphone invalide (ex. 0612345678).';
    }
    if (strlen($mdp) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($mdp !== $mdp2) {
        $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
    }

    // RG-01 : email unique
    if (!$erreurs) {
        $st = db()->prepare('SELECT id FROM utilisateur WHERE email = ?');
        $st->execute([$v['email']]);
        if ($st->fetch()) {
            $erreurs[] = 'Un compte existe déjà avec cette adresse email.';
        }
    }

    if (!$erreurs) {
        db()->prepare('INSERT INTO utilisateur (nom, prenom, email, telephone, mot_de_passe, genre, mode_entre_elles, role, statut, date_inscription)
                       VALUES (?, ?, ?, ?, ?, ?, ?, \'user\', \'actif\', ?)')
            ->execute([$v['nom'], $v['prenom'], strtolower($v['email']), str_replace(' ', '', $v['telephone']),
                       password_hash($mdp, PASSWORD_DEFAULT), $genre, $modeElles, maintenant()]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('succes', 'Bienvenue sur CovoitUp, ' . $v['prenom'] . ' !');
        redirect('profil/profil.php');
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="auth">
    <aside class="auth-visuel">
        <a class="logo" href="<?= url('index.php') ?>"><?= logo_svg(38) ?><span class="logo-texte">Covoit<strong>Up</strong></span></a>
        <div>
            <h2>Rejoignez la communauté</h2>
            <p>Un seul compte pour proposer et réserver des trajets partout au Maroc.</p>
        </div>
        <ul class="auth-points">
            <li><span class="ico-boite"><?= icone('bouclier', 18) ?></span> Conducteurs notés par la communauté</li>
            <li><span class="ico-boite"><?= icone('portefeuille', 18) ?></span> Frais partagés, prix connus à l'avance</li>
            <li><span class="ico-boite"><?= icone('fleur', 18) ?></span> Mode Entre Elles pour voyager sereinement</li>
        </ul>
    </aside>
    <div class="auth-formulaire">
    <h1>Créer un compte</h1>
    <p class="muted">Un seul compte pour proposer et réserver des trajets.</p>

    <?php if ($erreurs): ?>
        <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="form js-valider" novalidate>
        <?= csrf_champ() ?>
        <div class="ligne-2">
            <label>Prénom <input name="prenom" value="<?= e($v['prenom']) ?>" required></label>
            <label>Nom <input name="nom" value="<?= e($v['nom']) ?>" required></label>
        </div>
        <fieldset class="choix-genre">
            <legend>Vous êtes</legend>
            <label class="case"><input type="radio" name="genre" value="femme" <?= ($genre ?? '') === 'femme' ? 'checked' : '' ?> required> Une femme</label>
            <label class="case"><input type="radio" name="genre" value="homme" <?= ($genre ?? '') === 'homme' ? 'checked' : '' ?>> Un homme</label>
        </fieldset>
        <label class="case carte-elles" id="optionElles" <?= ($genre ?? '') === 'femme' ? '' : 'hidden' ?>>
            <input type="checkbox" name="mode_entre_elles" value="1" <?= !empty($modeElles) ? 'checked' : '' ?>>
            <span><?= icone('fleur', 16) ?> <strong>Activer le mode Entre Elles</strong><br>
                <small class="muted">Ne voir que des trajets avec une conductrice et des passagères. Modifiable à tout moment.</small></span>
        </label>
        <label>Email <input type="email" name="email" value="<?= e($v['email']) ?>" required></label>
        <label>Téléphone <input type="tel" name="telephone" value="<?= e($v['telephone']) ?>" placeholder="0612345678"
                                pattern="(\+212|0)[5-7][0-9]{8}" required></label>
        <label>Mot de passe <input type="password" name="mot_de_passe" minlength="8" required></label>
        <label>Confirmer le mot de passe <input type="password" name="confirmation" data-egal="mot_de_passe" required></label>
        <button class="btn btn-large btn-bloc" type="submit">Créer mon compte <?= icone('fleche', 18) ?></button>
    </form>
    <p class="centre">Déjà inscrit ? <a href="<?= url('auth/connexion.php') ?>">Se connecter</a></p>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
