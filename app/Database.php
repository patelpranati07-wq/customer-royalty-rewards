<?php
declare(strict_types=1);

final class Database {
    private static ?PDO $pdo = null;

    public static function connection(): PDO {
        if (self::$pdo) return self::$pdo;
        $path = getenv('DB_PATH') ?: dirname(__DIR__) . '/storage/loyalty.sqlite';
        if (!str_starts_with($path, DIRECTORY_SEPARATOR)) $path = dirname(__DIR__) . '/' . $path;
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        self::$pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        self::$pdo->exec('PRAGMA foreign_keys = ON');
        self::$pdo->exec('PRAGMA busy_timeout = 5000');
        self::schema(self::$pdo);
        self::seed(self::$pdo);
        return self::$pdo;
    }

    private static function schema(PDO $db): void {
        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'customer' CHECK(role IN ('customer','admin')),
            points INTEGER NOT NULL DEFAULT 0 CHECK(points >= 0), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS box_codes (
            id INTEGER PRIMARY KEY AUTOINCREMENT, code_hash TEXT NOT NULL UNIQUE,
            points_value INTEGER NOT NULL DEFAULT 10, batch_id TEXT NOT NULL,
            redeemed_by INTEGER NULL REFERENCES users(id), redeemed_at TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS rewards (
            id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '',
            point_cost INTEGER NOT NULL CHECK(point_cost > 0), active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS redemptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id),
            code_id INTEGER NOT NULL UNIQUE REFERENCES box_codes(id), points_earned INTEGER NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("CREATE TABLE IF NOT EXISTS reward_claims (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id),
            reward_id INTEGER NOT NULL REFERENCES rewards(id), points_spent INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT 'Pending', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");
    }

    private static function seed(PDO $db): void {
        $count = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($count === 0) {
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
            $batch = 'DEMO-SEED';
            foreach (['BOX-7K4M-9Q2P','BOX-8R3N-5W6T','BOX-2H9D-4C7V','BOX-6P1A-8L3X','BOX-5T8B-2M4J'] as $code) {
                $s = $db->prepare("INSERT OR IGNORE INTO box_codes(code_hash,points_value,batch_id) VALUES(?,?,?)");
                $s->execute([hash('sha256', $code),10,$batch]);
            }
        }
    }
}
