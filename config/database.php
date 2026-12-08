<?php
/**
 * Database Connection & Auto-Migration Handler
 * Modern Inventory System (Sortly x Odoo Style)
 */

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'inventaris_db');

class Database {
    private static ?PDO $instance = null;
    private static ?string $connectionError = null;

    public static function getConnection(): ?PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        try {
            // 1. Coba hubungkan ke MySQL server terlebih dahulu
            $dsnNoDb = sprintf("mysql:host=%s;port=%s;charset=utf8mb4", DB_HOST, DB_PORT);
            $pdoInit = new PDO($dsnNoDb, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 3
            ]);

            // 2. Buat database jika belum ada
            $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            // 3. Hubungkan ke database target
            $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4", DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);

            // 4. Periksa apakah tabel sudah ada. Jika belum, lakukan auto-migrasi
            self::checkAndRunMigrations($pdo);
            self::checkAndUpgradeSchema($pdo);

            self::$instance = $pdo;
            return self::$instance;

        } catch (PDOException $e) {
            self::$connectionError = $e->getMessage();
            return null;
        }
    }

    public static function getError(): ?string {
        return self::$connectionError;
    }

    private static function checkAndRunMigrations(PDO $pdo): void {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'products'");
            if ($stmt->rowCount() === 0) {
                // Jalankan schema.sql
                $schemaFile = __DIR__ . '/../database/schema.sql';
                if (file_exists($schemaFile)) {
                    $sql = file_get_contents($schemaFile);
                    $pdo->exec($sql);
                }

                // Jalankan seed.sql
                $seedFile = __DIR__ . '/../database/seed.sql';
                if (file_exists($seedFile)) {
                    $sqlSeed = file_get_contents($seedFile);
                    $pdo->exec($sqlSeed);
                }
            }
        } catch (PDOException $ex) {
            error_log("Migration notice: " . $ex->getMessage());
        }
    }

    /**
     * Auto-upgrade skema untuk database lama agar kompatibel dengan fitur Request/Realisasi & Satuan Distributor
     */
    private static function checkAndUpgradeSchema(PDO $pdo): void {
        try {
            // Upgrade tabel transactions
            $cols = $pdo->query("SHOW COLUMNS FROM transactions")->fetchAll(PDO::FETCH_COLUMN);
            if ($cols && !in_array('status', $cols)) {
                $pdo->exec("ALTER TABLE transactions ADD COLUMN status ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'completed' AFTER type");
                $pdo->exec("ALTER TABLE transactions ADD COLUMN requested_by INT NULL AFTER user_id");
                $pdo->exec("ALTER TABLE transactions ADD COLUMN realized_by INT NULL AFTER requested_by");
                $pdo->exec("ALTER TABLE transactions ADD COLUMN realized_at TIMESTAMP NULL AFTER realized_by");
                $pdo->exec("ALTER TABLE transactions ADD COLUMN realization_notes TEXT NULL AFTER notes");
                $pdo->exec("UPDATE transactions SET requested_by = user_id, realized_by = user_id, realized_at = created_at WHERE status = 'completed'");
            }

            // Upgrade tabel transaction_items
            $itemCols = $pdo->query("SHOW COLUMNS FROM transaction_items")->fetchAll(PDO::FETCH_COLUMN);
            if ($itemCols && !in_array('requested_qty', $itemCols)) {
                $pdo->exec("ALTER TABLE transaction_items ADD COLUMN requested_qty INT NOT NULL DEFAULT 0 AFTER location_id");
                $pdo->exec("ALTER TABLE transaction_items ADD COLUMN notes VARCHAR(255) NULL AFTER expiry_date");
                $pdo->exec("UPDATE transaction_items SET requested_qty = qty");
            }

            // Upgrade tabel stock_opnames
            $opCols = $pdo->query("SHOW COLUMNS FROM stock_opnames")->fetchAll(PDO::FETCH_COLUMN);
            if ($opCols && !in_array('requested_by', $opCols)) {
                $pdo->exec("ALTER TABLE stock_opnames MODIFY COLUMN status ENUM('pending', 'draft', 'submitted', 'completed', 'cancelled') NOT NULL DEFAULT 'draft'");
                $pdo->exec("ALTER TABLE stock_opnames ADD COLUMN requested_by INT NULL AFTER user_id");
                $pdo->exec("ALTER TABLE stock_opnames ADD COLUMN realized_by INT NULL AFTER requested_by");
            }

            // Konversi satuan Kg/Liter ke standar distributor Pax/Pcs jika masih bawaan lama
            $pdo->exec("UPDATE units SET name = 'Pax / Kemasan', symbol = 'Pax' WHERE symbol = 'Kg'");
            $pdo->exec("UPDATE units SET name = 'Karton / Dus', symbol = 'Ctn' WHERE symbol = 'Liter'");
            $pdo->exec("UPDATE units SET name = 'Lusin / Dozen', symbol = 'Lsn' WHERE symbol = 'Pak'");

            // Upgrade role ke 3 role: superadmin, gudang, petugas
            $roleType = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
            if ($roleType && strpos($roleType['Type'], 'superadmin') === false) {
                $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'superadmin', 'gudang', 'petugas') NOT NULL DEFAULT 'petugas'");
                $pdo->exec("UPDATE users SET role = 'superadmin' WHERE role = 'admin'");
                $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin', 'gudang', 'petugas') NOT NULL DEFAULT 'petugas'");
            }

            // Pastikan akun demo 'gudang' tersedia dan passwordnya sesuai ('gudang123')
            $gudangHash = '$2y$10$C/grk6Td2dcOpiqle/mkUOPwrDxth18f8hASfBgGWUb2ssx0dVeJu';
            $gudangRow = $pdo->query("SELECT id, password FROM users WHERE username = 'gudang' LIMIT 1")->fetch();
            if (!$gudangRow) {
                $stmtInsG = $pdo->prepare("INSERT INTO users (username, name, email, password, role, phone, is_active) VALUES ('gudang', 'Andi Pratama (Bagian Gudang)', 'gudang@inventaris.com', :pwd, 'gudang', '085611223344', 1)");
                $stmtInsG->execute(['pwd' => $gudangHash]);
            } elseif ($gudangRow['password'] === '$2y$10$OyjF0pd4umWKJXwptxrn5Oai283CRKT4kojqmwLsDVMgBzycYmRZq') {
                $stmtUpdG = $pdo->prepare("UPDATE users SET password = :pwd, role = 'gudang', is_active = 1 WHERE id = :id");
                $stmtUpdG->execute(['pwd' => $gudangHash, 'id' => $gudangRow['id']]);
            }

            // Buat tabel notifications jika belum ada
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS notifications (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    target_role ENUM('superadmin', 'gudang', 'petugas') NOT NULL,
                    target_user_id INT NULL,
                    transaction_id INT NULL,
                    title VARCHAR(150) NOT NULL,
                    message TEXT NOT NULL,
                    detail_payload TEXT NULL,
                    is_read TINYINT(1) NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            // Tambah kolom invoice_no pada stock_mutations jika belum ada (untuk Cetak Faktur Mutasi permanen)
            $mutCols = $pdo->query("SHOW COLUMNS FROM stock_mutations")->fetchAll(PDO::FETCH_COLUMN);
            if ($mutCols && !in_array('invoice_no', $mutCols)) {
                $pdo->exec("ALTER TABLE stock_mutations ADD COLUMN invoice_no VARCHAR(30) NULL AFTER reference_no");
                $pdo->exec("CREATE INDEX idx_stock_mutations_invoice_no ON stock_mutations(invoice_no)");
            }

            // Pastikan setting alamat & kontak perusahaan tersedia untuk Kop Faktur
            $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('company_name', 'Inventa Logistik Mandiri')");
            $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('company_address', 'Jl. Raya Logistik Industri No. 88, Kawasan Pergudangan, Jakarta')");
            $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('company_contact', 'Telp: (021) 555-0199 | Email: gudang@inventaris.com')");
        } catch (PDOException $ex) {
            error_log("Upgrade notice: " . $ex->getMessage());
        }
    }
}

