<?php
/**
 * Database Configuration File
 * Salary Processing System
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');
define('DB_NAME', 'salary_processing_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// System Application Settings
define('APP_NAME', 'Salary Processing System');
define('APP_CURRENCY', 'KES');
define('APP_TIMEZONE', 'Africa/Nairobi');

// Set default timezone
date_default_timezone_set(APP_TIMEZONE);

/**
 * Returns a singleton PDO instance with secure defaults
 * 
 * @return PDO
 * @throws PDOException
 */
function getDbConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log real error internally and show clean error without leaking credentials
            error_log('Database Connection Error: ' . $e->getMessage());
            die('
                <div style="font-family: sans-serif; max-width: 600px; margin: 60px auto; padding: 25px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff;">
                    <h3 style="color: #c53030; margin-top: 0;">Database Connection Notice</h3>
                    <p>Could not connect to the database <code>' . htmlspecialchars(DB_NAME) . '</code>.</p>
                    <p>Please make sure:</p>
                    <ol>
                        <li>Your MySQL/MariaDB server is running (e.g. via XAMPP Control Panel).</li>
                        <li>The database has been imported using <code>database/schema.sql</code>.</li>
                        <li>Credentials in <code>config/database.php</code> match your local MySQL configuration.</li>
                    </ol>
                    <p style="font-size: 0.9em; color: #718096;">If you are running the initial setup, please run the migration script or use phpMyAdmin to create the database.</p>
                </div>
            ');
        }
    }

    return $pdo;
}
