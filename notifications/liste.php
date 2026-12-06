<?php
require_once __DIR__ . '/../includes/functions.php';
$u = exiger_connexion();
$titre = 'Notifications';

// Ouvrir une notification : la marquer comme lue puis suivre son lien
if (isset($_GET['ouvrir'])) {
    $st = db()->prepare('SELECT * FROM notification WHERE id = ? AND id_utilisateur = ?');
    $st->execute([(int) $_GET['ouvrir'], $u['id']]);
    if ($n = $st->fetch()) {
        db()->prepare('UPDATE notification SET lu = 1 WHERE id = ?')->execute([$n['id']]);
        redirect($n['lien'] ?: 'notifications/liste.php');
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    db()->prepare('UPDATE notification SET lu = 1 WHERE id_utilisateur = ?')->execute([$u['id']]);
    redirect('notifications/liste.php');
}

$st = db()->prepare('SELECT * FROM notification WHERE id_utilisateur = ? ORDER BY date_notification DESC, id DESC LIMIT 50');
$st->execute([$u['id']]);
$notifs = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="titre-section">
    <h1>Notifications</h1>
    <?php if (array_filter($notifs, fn($n) => !$n['lu'])): ?>
        <form method="post"><?= csrf_champ() ?><button class="btn btn-secondaire btn-petit">Tout marquer comme lu</button></form>
    <?php endif; ?>
</div>

<?php if (!$notifs): ?>
    <p class="vide-etat carte"><span class="ico-boite"><?= icone('cloche', 20) ?></span><br>Aucune notification pour le moment.</p>
<?php else: ?>
    <ul class="notifications carte">
        <?php foreach ($notifs as $n): ?>
            <li class="<?= $n['lu'] ? '' : 'non-lue' ?>">
                <a href="<?= url('notifications/liste.php?ouvrir=' . (int) $n['id']) ?>">
                    <span><?= e($n['message']) ?></span>
                    <small class="muted"><?= e(date_fr($n['date_notification'], false)) ?> à <?= heure_fr($n['date_notification']) ?></small>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
