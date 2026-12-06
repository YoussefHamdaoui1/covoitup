<?php
require_once __DIR__ . '/../includes/functions.php';

$_SESSION = [];
session_destroy();
session_start();
flash('info', 'Vous êtes déconnecté. À bientôt !');
redirect('index.php');
