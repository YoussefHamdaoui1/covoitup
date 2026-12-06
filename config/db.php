<?php
/**
 * Connexion à la base de données avec PDO.
 * Adaptez ces valeurs à votre installation (XAMPP / WAMP : root sans mot de passe par défaut).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'covoitup');
define('DB_USER', 'root');
define('DB_PASS', '');

/** Dossier où sont stockées les photos de profil */
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

/**
 * URL de base de l'application, calculée automatiquement.
 * Ex. : http://localhost/covoitup/  ->  BASE_URL = '/covoitup/'
 */
$racine  = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$base    = ($docRoot !== '' && strpos($racine, $docRoot) === 0) ? substr($racine, strlen($docRoot)) : '';
define('BASE_URL', rtrim($base, '/') . '/');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            // DB_DSN (variable d'environnement) permet de tester avec une autre base si besoin
            $dsn = getenv('DB_DSN') ?: 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('<p style="font-family:sans-serif;padding:2rem">Connexion à la base impossible. '
              . 'Vérifiez que MySQL est démarré et que la base <b>covoitup</b> a été importée '
              . '(fichier <code>sql/covoiturage.sql</code>).</p>');
        }
    }
    return $pdo;
}
