<?php
/**
 * Glowwell.com — PDO Database Connection Singleton
 */

require_once __DIR__ . '/../config.php';

class DB {
    private static ?PDO $instance = null;

    /**
     * Get the active PDO connection instance.
     * 
     * @return PDO
     */
    public static function connect(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false, // True native prepared statements
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ];
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (DEV_MODE) {
                    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
                } else {
                    error_log("Database connection failed: " . $e->getMessage());
                    die("A database connection error occurred. Please configure database credentials in config.php.");
                }
            }
        }
        return self::$instance;
    }
}
