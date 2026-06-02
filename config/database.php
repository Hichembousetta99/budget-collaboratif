<?php
// ============================================================
// Configuration base de données & constantes globales
// ============================================================

define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_NAME',    'budget_collaboratif');
define('DB_CHARSET', 'utf8mb4');

// URL de base (adaptez si votre dossier a un nom différent)
define('BASE_URL',  'http://localhost/budget-collaboratif/');
define('APP_NAME',  'BudgetCollab');
define('APP_VERSION', '1.0.0');

// Chemins absolus
define('ROOT_PATH',     dirname(__DIR__));
define('CLASSES_PATH',  ROOT_PATH . '/classes');
define('INCLUDES_PATH', ROOT_PATH . '/includes');

/**
 * Singleton PDO — une seule connexion par requête HTTP
 */
class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // En production, loguez l'erreur — ne l'affichez pas
            error_log('DB Connection error: ' . $e->getMessage());
            die(json_encode(['error' => 'Erreur de connexion à la base de données.']));
        }
    }

    /** Récupère l'instance unique */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Retourne la connexion PDO */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    // Empêche le clonage / désérialisation
    private function __clone() {}
    public function __wakeup() {}
}
