<?php
declare(strict_types=1);

final class Database {
    private static ?PDO $pdo = null;

    public static function connection(): PDO {
        if (self::$pdo) return self::$pdo;

        // Load project-root .env values when present (existing process variables take priority).
        $envFile = dirname(__DIR__) . '/.env';
        if (is_file($envFile) && is_readable($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key); $value = trim($value);
                if ($key !== '' && getenv($key) === false) {
                    putenv($key . '=' . $value);
                    $_ENV[$key] = $value;
                }
            }
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $name = getenv('DB_NAME') ?: 'customer_loyalty';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
        self::$pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        self::schema(self::$pdo);
        self::seed(self::$pdo);
        return self::$pdo;
    }

    private static function schema(PDO $db): void {
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
            points INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT chk_users_points CHECK (points >= 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS box_codes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            code_hash CHAR(64) NOT NULL UNIQUE,
            points_value INT NOT NULL DEFAULT 10,
            batch_id VARCHAR(40) NOT NULL,
            redeemed_by BIGINT UNSIGNED NULL,
            redeemed_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_box_codes_user FOREIGN KEY (redeemed_by) REFERENCES users(id),
            INDEX idx_box_codes_batch (batch_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS product_boxes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            box_label VARCHAR(120) NOT NULL,
            code_id BIGINT UNSIGNED NOT NULL UNIQUE,
            created_by BIGINT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_product_boxes_code FOREIGN KEY (code_id) REFERENCES box_codes(id),
            CONSTRAINT fk_product_boxes_admin FOREIGN KEY (created_by) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS rewards (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(160) NOT NULL,
            description TEXT NOT NULL,
            point_cost INT NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT chk_rewards_point_cost CHECK (point_cost > 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS redemptions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            code_id BIGINT UNSIGNED NOT NULL UNIQUE,
            points_earned INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_redemptions_user FOREIGN KEY (user_id) REFERENCES users(id),
            CONSTRAINT fk_redemptions_code FOREIGN KEY (code_id) REFERENCES box_codes(id),
            INDEX idx_redemptions_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS reward_claims (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            reward_id BIGINT UNSIGNED NOT NULL,
            points_spent INT NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'Pending',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_reward_claims_user FOREIGN KEY (user_id) REFERENCES users(id),
            CONSTRAINT fk_reward_claims_reward FOREIGN KEY (reward_id) REFERENCES rewards(id),
            INDEX idx_reward_claims_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private static function seed(PDO $db): void {
        if ((int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
            $s = $db->prepare("INSERT INTO users(name,email,password_hash,role,points) VALUES(?,?,?,?,?)");
            $s->execute(['Factory Admin','admin@example.com',password_hash('Admin123!', PASSWORD_DEFAULT),'admin',0]);
            $s->execute(['Demo Customer','customer@example.com',password_hash('Customer123!', PASSWORD_DEFAULT),'customer',0]);
        }
        if ((int)$db->query("SELECT COUNT(*) FROM rewards")->fetchColumn() === 0) {
            $s = $db->prepare("INSERT INTO rewards(name,description,point_cost) VALUES(?,?,?)");
            $s->execute(['₹100 product voucher','A ₹100 discount on your next eligible purchase.',100]);
            $s->execute(['Branded merchandise','A factory-branded gift item.',150]);
            $s->execute(['₹500 product voucher','A ₹500 discount on your next eligible purchase.',400]);
        }
        if ((int)$db->query("SELECT COUNT(*) FROM box_codes")->fetchColumn() === 0) {
            $s = $db->prepare("INSERT INTO box_codes(code_hash,points_value,batch_id) VALUES(?,?,?)");
            foreach (['BOX-7K4M-9Q2P','BOX-8R3N-5W6T','BOX-2H9D-4C7V','BOX-6P1A-8L3X','BOX-5T8B-2M4J'] as $code) {
                $s->execute([hash('sha256', $code),10,'DEMO-SEED']);
            }
        }
    }
}
