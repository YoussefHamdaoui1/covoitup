<?php
require_once __DIR__ . '/../includes/functions.php';
$titre = 'Connexion';

if (utilisateur()) {
    redirect('index.php');
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $email = trim($_POST['email'] ?? '');
    $st = db()->prepare('SELECT * FROM utilisateur WHERE email = ?');
    $st->execute([strtolower($email)]);
    $u = $st->fetch();

    if (!$u || !password_verify($_POST['mot_de_passe'] ?? '', $u['mot_de_passe'])) {
        $erreur = 'Email ou mot de passe incorrect.';
    } elseif ($u['statut'] === 'suspendu') {
        // RG-12
        $erreur = 'Ce compte a été suspendu par l\'administrateur.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $u['id'];
        flash('succes', 'Bonjour ' . $u['prenom'] . ' !');
        $retour = $_SESSION['retour'] ?? '';
        unset($_SESSION['retour']);
        if ($retour !== '' && strpos($retour, BASE_URL) === 0) {
            header('Location: ' . $retour);
            exit;
        }
        redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="auth">
    <aside class="auth-visuel">
        <a class="logo" href="<?= url('index.php') ?>"><?= logo_svg(38) ?><span class="logo-texte">Covoit<strong>Up</strong></span></a>
        <div>
            <h2>Bon retour parmi nous !</h2>
            <p>Connectez-vous pour réserver une place ou publier votre prochain trajet.</p>
        </div>
        <ul class="auth-points">
            <li><span class="ico-boite"><?= icone('bouclier', 18) ?></span> Conducteurs notés par la communauté</li>
            <li><span class="ico-boite"><?= icone('portefeuille', 18) ?></span> Frais partagés, prix connus à l'avance</li>
            <li><span class="ico-boite"><?= icone('fleur', 18) ?></span> Mode Entre Elles pour voyager sereinement</li>
        </ul>
    </aside>
    <div class="auth-formulaire">
    <h1>Connexion</h1>
    <p class="muted">Heureux de vous revoir sur CovoitUp.</p>
    <?php if ($erreur): ?><div class="alerte alerte-erreur"><?= e($erreur) ?></div><?php endif; ?>

    <form method="post" class="form js-valider" novalidate>
        <?= csrf_champ() ?>
        <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
        <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
        <button class="btn btn-large btn-bloc" type="submit"><?= icone('cadenas', 18) ?> Se connecter</button>
    </form>
    <p class="centre">Pas encore de compte ? <a href="<?= url('auth/inscription.php') ?>">Créer un compte</a></p>

    <details class="comptes-demo">
        <summary>Comptes de démonstration</summary>
        <p>Administrateur : <code>admin@covoitup.ma</code> / <code>Admin123!</code><br>
           Conducteur : <code>youssef@covoitup.ma</code> / <code>Test1234</code><br>
           Passager : <code>adam@covoitup.ma</code> / <code>Test1234</code></p>
    </details>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
