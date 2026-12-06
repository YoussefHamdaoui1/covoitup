<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Modifier mon profil';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'infos') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $tel = str_replace(' ', '', trim($_POST['telephone'] ?? ''));
        $description = trim($_POST['description'] ?? '');

        if ($nom === '' || $prenom === '') $erreurs[] = 'Le nom et le prénom sont obligatoires.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = 'Adresse email invalide.';
        if (!preg_match('/^(\+212|0)[5-7][0-9]{8}$/', $tel)) $erreurs[] = 'Numéro de téléphone invalide.';
        if (mb_strlen($description) > 500) $erreurs[] = 'La description ne doit pas dépasser 500 caractères.';

        $st = db()->prepare('SELECT id FROM utilisateur WHERE email = ? AND id <> ?');
        $st->execute([$email, $u['id']]);
        if ($st->fetch()) $erreurs[] = 'Cette adresse email est déjà utilisée.';

        // Photo de profil (facultative)
        $photo = $u['photo'];
        if (!empty($_FILES['photo']['name'])) {
            $f = $_FILES['photo'];
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = $f['error'] === UPLOAD_ERR_OK ? mime_content_type($f['tmp_name']) : '';
            if (!isset($types[$mime])) {
                $erreurs[] = 'La photo doit être une image JPG, PNG ou WEBP.';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $erreurs[] = 'La photo ne doit pas dépasser 2 Mo.';
            } elseif (!$erreurs) {
                $nomFichier = 'u' . $u['id'] . '_' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
                if (move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $nomFichier)) {
                    if ($photo && is_file(UPLOAD_DIR . $photo)) {
                        unlink(UPLOAD_DIR . $photo);
                    }
                    $photo = $nomFichier;
                } else {
                    $erreurs[] = 'Impossible d\'enregistrer la photo (droits du dossier uploads).';
                }
            }
        }

        // Genre : choisi une seule fois (comptes créés avant le mode Entre Elles).
        // Ensuite seul l'administrateur peut le corriger, pour éviter les abus sur les trajets entre femmes.
        $genre = $u['genre'];
        if ($genre === null && isset($_POST['genre'])) {
            if (!in_array($_POST['genre'], ['femme', 'homme'], true)) {
                $erreurs[] = 'Genre invalide.';
            } else {
                $genre = $_POST['genre'];
            }
        }

        if (!$erreurs) {
            db()->prepare('UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, telephone = ?, description = ?, photo = ?, genre = ? WHERE id = ?')
                ->execute([$nom, $prenom, $email, $tel, $description ?: null, $photo, $genre, $u['id']]);
            flash('succes', 'Profil mis à jour.');
            redirect('profil/profil.php');
        }
    }

    if ($action === 'mdp') {
        $actuel = $_POST['actuel'] ?? '';
        $nouveau = $_POST['nouveau'] ?? '';
        if (!password_verify($actuel, $u['mot_de_passe'])) $erreurs[] = 'Mot de passe actuel incorrect.';
        if (strlen($nouveau) < 8) $erreurs[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        if ($nouveau !== ($_POST['confirmation'] ?? '')) $erreurs[] = 'Les deux nouveaux mots de passe ne correspondent pas.';
        if (!$erreurs) {
            db()->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?')
                ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $u['id']]);
            flash('succes', 'Mot de passe modifié.');
            redirect('profil/profil.php');
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<h1>Modifier mon profil</h1>
<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="grille-2">
    <form method="post" enctype="multipart/form-data" class="carte form js-valider" novalidate>
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="infos">
        <h2>Mes informations</h2>
        <div class="photo-ligne">
            <?= avatar($u, 'l') ?>
            <label>Photo de profil <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="js-apercu"></label>
        </div>
        <div class="ligne-2">
            <label>Prénom <input name="prenom" value="<?= e($u['prenom']) ?>" required></label>
            <label>Nom <input name="nom" value="<?= e($u['nom']) ?>" required></label>
        </div>
        <label>Email <input type="email" name="email" value="<?= e($u['email']) ?>" required></label>
        <label>Téléphone <input type="tel" name="telephone" value="<?= e($u['telephone']) ?>" pattern="(\+212|0)[5-7][0-9]{8}" required></label>
        <?php if ($u['genre'] === null): ?>
            <fieldset class="choix-genre">
                <legend>Vous êtes <small class="muted">(nécessaire pour le mode Entre Elles)</small></legend>
                <label class="case"><input type="radio" name="genre" value="femme"> Une femme</label>
                <label class="case"><input type="radio" name="genre" value="homme"> Un homme</label>
            </fieldset>
        <?php else: ?>
            <p class="muted">Genre : <strong><?= $u['genre'] === 'femme' ? 'Femme' : 'Homme' ?></strong>
                <small>(pour le corriger, contactez l'administrateur)</small></p>
        <?php endif; ?>
        <label>Description <textarea name="description" rows="4" maxlength="500" placeholder="Présentez-vous en quelques mots"><?= e($u['description']) ?></textarea></label>
        <button class="btn" type="submit">Enregistrer</button>
    </form>

    <?php if (est_femme($u)): ?>
        <?php $modeElles = (int) $u['mode_entre_elles'] === 1; ?>
        <form method="post" action="<?= url('profil/entre_elles.php') ?>" class="carte form carte-elles">
            <?= csrf_champ() ?>
            <input type="hidden" name="retour" value="profil/modifier_profil.php">
            <input type="hidden" name="actif" value="<?= $modeElles ? '0' : '1' ?>">
            <h2><?= icone('fleur', 22) ?> Mode Entre Elles <?= $modeElles ? badge_statut('actif') : '' ?></h2>
            <p>Quand ce mode est activé, vous ne voyez que les trajets <strong>proposés par une conductrice</strong> et
               <strong>réservés aux passagères</strong>. Vous pouvez aussi publier vos propres trajets Entre Elles.</p>
            <button class="btn <?= $modeElles ? 'btn-secondaire' : 'btn-elles' ?>" type="submit">
                <?= $modeElles ? 'Désactiver le mode' : 'Activer le mode Entre Elles' ?>
            </button>
        </form>
    <?php endif; ?>

    <form method="post" class="carte form js-valider" novalidate>
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="mdp">
        <h2>Changer de mot de passe</h2>
        <label>Mot de passe actuel <input type="password" name="actuel" required></label>
        <label>Nouveau mot de passe <input type="password" name="nouveau" minlength="8" required></label>
        <label>Confirmer <input type="password" name="confirmation" data-egal="nouveau" required></label>
        <button class="btn btn-secondaire" type="submit">Changer le mot de passe</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
