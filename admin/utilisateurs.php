<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = exiger_admin();
$titre = 'Gestion des utilisateurs';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id === (int) $admin['id']) {
        flash('erreur', 'Vous ne pouvez pas modifier votre propre compte ici.');
    } elseif ($action === 'suspendre' || $action === 'reactiver') {
        $statut = $action === 'suspendre' ? 'suspendu' : 'actif';
        db()->prepare("UPDATE utilisateur SET statut = ? WHERE id = ? AND role = 'user'")->execute([$statut, $id]);
        flash('succes', $action === 'suspendre' ? 'Compte suspendu.' : 'Compte réactivé.');
    } elseif ($action === 'genre') {
        // Correction du genre par l'admin ; un homme ne peut pas garder le mode Entre Elles actif
        $genre = $_POST['genre'] ?? '';
        if (in_array($genre, ['femme', 'homme'], true)) {
            db()->prepare("UPDATE utilisateur SET genre = ?, mode_entre_elles = IF(? = 'femme', mode_entre_elles, 0) WHERE id = ? AND role = 'user'")
                ->execute([$genre, $genre, $id]);
            flash('succes', 'Genre mis à jour.');
        }
    } elseif ($action === 'supprimer') {
        $st = db()->prepare('SELECT photo FROM utilisateur WHERE id = ?');
        $st->execute([$id]);
        $photo = $st->fetchColumn();
        if ($photo && is_file(UPLOAD_DIR . $photo)) {
            unlink(UPLOAD_DIR . $photo);
        }
        db()->prepare("DELETE FROM utilisateur WHERE id = ? AND role = 'user'")->execute([$id]);
        flash('succes', 'Utilisateur supprimé avec ses trajets et réservations.');
    }
    redirect('admin/utilisateurs.php' . (isset($_GET['q']) ? '?q=' . urlencode($_GET['q']) : ''));
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.*,
        (SELECT COUNT(*) FROM trajet t WHERE t.id_conducteur = u.id) AS nb_trajets,
        (SELECT COUNT(*) FROM reservation r WHERE r.id_passager = u.id) AS nb_resas,
        (SELECT AVG(note) FROM avis a WHERE a.id_cible = u.id) AS note
        FROM utilisateur u";
$params = [];
if ($q !== '') {
    $sql .= ' WHERE u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?';
    $params = array_fill(0, 3, '%' . $q . '%');
}
$st = db()->prepare($sql . ' ORDER BY u.id');
$st->execute($params);
$utilisateurs = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h1>Administration</h1>
<?php require __DIR__ . '/nav.php'; ?>

<form class="barre-filtre" method="get">
    <input name="q" value="<?= e($q) ?>" placeholder="Rechercher par nom ou email">
    <button class="btn btn-petit">Rechercher</button>
</form>

<div class="tableau-conteneur"><table class="tableau">
    <thead><tr><th>Utilisateur</th><th>Contact</th><th>Genre</th><th>Trajets</th><th>Réservations</th><th>Note</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($utilisateurs as $x): ?>
        <tr>
            <td><a href="<?= url('profil/profil.php?id=' . (int) $x['id']) ?>"><?= avatar($x, 'xs') ?> <?= e($x['prenom'] . ' ' . $x['nom']) ?></a>
                <?php if ($x['role'] === 'admin'): ?><span class="badge badge-neutre">Admin</span><?php endif; ?></td>
            <td><small><?= e($x['email']) ?><br><?= e($x['telephone']) ?></small></td>
            <td>
                <?php if ($x['role'] !== 'admin'): ?>
                    <form method="post" class="form-genre">
                        <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                        <input type="hidden" name="action" value="genre">
                        <select name="genre" onchange="this.form.submit()" aria-label="Genre de <?= e($x['prenom']) ?>">
                            <?php if ($x['genre'] === null): ?><option value="" selected>Non renseigné</option><?php endif; ?>
                            <option value="femme" <?= $x['genre'] === 'femme' ? 'selected' : '' ?>>Femme</option>
                            <option value="homme" <?= $x['genre'] === 'homme' ? 'selected' : '' ?>>Homme</option>
                        </select>
                    </form>
                    <?php if ((int) $x['mode_entre_elles'] === 1): ?><?= badge_entre_elles() ?><?php endif; ?>
                <?php else: ?>–<?php endif; ?>
            </td>
            <td><?= (int) $x['nb_trajets'] ?></td>
            <td><?= (int) $x['nb_resas'] ?></td>
            <td><?= $x['note'] ? number_format((float) $x['note'], 1, ',', '') . ' ★' : '–' ?></td>
            <td><?= badge_statut($x['statut']) ?></td>
            <td class="actions-cellule">
                <?php if ($x['role'] !== 'admin'): ?>
                    <form method="post">
                        <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                        <?php if ($x['statut'] === 'actif'): ?>
                            <button class="btn btn-petit btn-secondaire" name="action" value="suspendre">Suspendre</button>
                        <?php else: ?>
                            <button class="btn btn-petit" name="action" value="reactiver">Réactiver</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" class="js-confirmer" data-message="Supprimer définitivement ce compte et toutes ses données ?">
                        <?= csrf_champ() ?><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
                        <button class="btn btn-petit btn-danger" name="action" value="supprimer">Supprimer</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
