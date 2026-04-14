<?php
/**
 * config.php — TechPass configuration file
 * Use correct InfinityFree DB credentials from your control panel.
 */

define('DB_HOST', 'localhost');   // example: sql104.infinityfree.com
define('DB_NAME', 'techpass');     // your full database name
define('DB_USER', 'root');              // your MySQL username
define('DB_PASS', '');     // your MySQL password

define('SITE_URL', 'https://techpass.great-site.net');
define('SITE_NAME', 'TechPass');

// Enable safe sessions and logging
session_start();
ini_set('display_errors', 0);     // Turn off on live site
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log'); // Error log in /php/error.log

/**
 * Returns a PDO connection instance.
 */
function getPDO() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log the actual error for debugging
            error_log("DB connection failed: " . $e->getMessage());

            // Send a generic error to the client
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Server configuration error'
            ]);
            exit;
        }
    }

    return $pdo;
}
?>
