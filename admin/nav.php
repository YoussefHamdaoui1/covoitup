<?php if (!defined('BASE_URL')) { http_response_code(404); exit; } ?>
<nav class="admin-nav">
    <a href="<?= url('admin/dashboard.php') ?>"<?= actif('dashboard') ?>><?= icone('graphique', 17) ?> Tableau de bord</a>
    <a href="<?= url('admin/utilisateurs.php') ?>"<?= actif('utilisateurs') ?>><?= icone('utilisateurs', 17) ?> Utilisateurs</a>
    <a href="<?= url('admin/trajets.php') ?>"<?= actif('admin/trajets') ?>><?= icone('voiture', 17) ?> Trajets</a>
    <a href="<?= url('admin/signalements.php') ?>"<?= actif('signalements') ?>><?= icone('drapeau', 17) ?> Signalements</a>
</nav>
