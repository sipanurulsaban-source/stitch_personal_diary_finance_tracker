<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/../komponen/auth.php';
requireLoginJson();

try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(150) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            daily_budget DECIMAL(15,2) UNSIGNED NOT NULL DEFAULT 150000,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS diary (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(150) NOT NULL,
            tanggal DATE NOT NULL,
            isi TEXT NOT NULL,
            tags VARCHAR(500) NOT NULL DEFAULT '',
            pemantik VARCHAR(255) NOT NULL DEFAULT '',
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS transaksi (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            jenis ENUM('income', 'expense') NOT NULL,
            nominal DECIMAL(15,2) UNSIGNED NOT NULL,
            tanggal DATE NOT NULL,
            keterangan VARCHAR(255) NOT NULL,
            dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS todos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            tugas VARCHAR(255) NOT NULL,
            status TINYINT(1) NOT NULL DEFAULT 0,
            tanggal DATE NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_todos_user_date (user_id, tanggal),
            CONSTRAINT fk_todos_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS pengaturan_user (
            user_id INT UNSIGNED PRIMARY KEY,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            jam VARCHAR(5) NOT NULL DEFAULT '21:00',
            bunyi VARCHAR(30) NOT NULL DEFAULT 'lonceng lembut',
            pesan VARCHAR(255) NOT NULL DEFAULT 'Waktunya mengisi diary Craft hari ini!',
            diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_pengaturan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $userColumns = $pdo->query("SHOW COLUMNS FROM users");
    $existingUserColumns = [];
    foreach ($userColumns->fetchAll() as $column) {
        $existingUserColumns[strtolower((string) $column['Field'])] = true;
    }
    if (!isset($existingUserColumns['daily_budget'])) {
        $pdo->exec(
            "ALTER TABLE users
             ADD COLUMN daily_budget DECIMAL(15,2) UNSIGNED NOT NULL DEFAULT 150000 AFTER password"
        );
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_tags (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            nama_tag VARCHAR(50) NOT NULL,
            UNIQUE KEY uq_user_tag (user_id, nama_tag),
            INDEX idx_user_tags_user_id (user_id),
            CONSTRAINT fk_user_tags_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_prompts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            pertanyaan VARCHAR(255) NOT NULL,
            INDEX idx_user_prompts_user_id (user_id),
            CONSTRAINT fk_user_prompts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS habits (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            nama VARCHAR(100) NOT NULL,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_habits_user_id (user_id),
            CONSTRAINT fk_habits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS habit_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            habit_id INT UNSIGNED NOT NULL,
            tanggal DATE NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_habit_day (habit_id, tanggal),
            INDEX idx_habit_logs_user_date (user_id, tanggal),
            CONSTRAINT fk_habit_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_habit_logs_habit FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $diaryColumns = $pdo->query("SHOW COLUMNS FROM diary");
    $existingDiaryColumns = [];
    foreach ($diaryColumns->fetchAll() as $column) {
        $existingDiaryColumns[strtolower((string) $column['Field'])] = true;
    }

    if (!isset($existingDiaryColumns['tags'])) {
        $pdo->exec(
            "ALTER TABLE diary
             ADD COLUMN tags VARCHAR(500) NOT NULL DEFAULT '' AFTER isi"
        );
    }
    if (!isset($existingDiaryColumns['pemantik'])) {
        $pdo->exec(
            "ALTER TABLE diary
             ADD COLUMN pemantik VARCHAR(255) NOT NULL DEFAULT '' AFTER tags"
        );
    }
    if (!isset($existingDiaryColumns['user_id'])) {
        $pdo->exec("ALTER TABLE diary ADD COLUMN user_id INT UNSIGNED NULL AFTER id");
        $pdo->exec("ALTER TABLE diary ADD INDEX idx_diary_user_id (user_id)");
    }

    $transaksiColumns = $pdo->query("SHOW COLUMNS FROM transaksi");
    $existingTransaksiColumns = [];
    foreach ($transaksiColumns->fetchAll() as $column) {
        $existingTransaksiColumns[strtolower((string) $column['Field'])] = true;
    }
    if (!isset($existingTransaksiColumns['user_id'])) {
        $pdo->exec("ALTER TABLE transaksi ADD COLUMN user_id INT UNSIGNED NULL AFTER id");
        $pdo->exec("ALTER TABLE transaksi ADD INDEX idx_transaksi_user_id (user_id)");
    }

    $columns = $pdo->query("SHOW COLUMNS FROM transaksi LIKE 'jenis'");
    $column = $columns->fetch();
    $type = strtolower((string) ($column['Type'] ?? ''));
    if (!str_contains($type, "'income'") || !str_contains($type, "'expense'")) {
        $pdo->exec(
            "UPDATE transaksi
             SET jenis = CASE
                WHEN jenis = 'pemasukan' THEN 'income'
                WHEN jenis = 'pengeluaran' THEN 'expense'
                WHEN jenis = '' THEN 'expense'
                ELSE jenis
             END"
        );

        $foreignKeys = $pdo->query(
            "SELECT TABLE_NAME, CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND REFERENCED_TABLE_NAME = 'users'"
        );
        $existingForeignKeys = [];
        foreach ($foreignKeys->fetchAll() as $foreignKey) {
            $existingForeignKeys[
                (string) $foreignKey['TABLE_NAME'] . ':' . (string) $foreignKey['CONSTRAINT_NAME']
            ] = true;
        }

        $diaryForeignKeyExists = false;
        foreach (array_keys($existingForeignKeys) as $key) {
            if (str_starts_with($key, 'diary:')) {
                $diaryForeignKeyExists = true;
                break;
            }
        }
        if (!$diaryForeignKeyExists) {
            $pdo->exec(
                "ALTER TABLE diary
                 ADD CONSTRAINT fk_diary_user
                 FOREIGN KEY (user_id) REFERENCES users(id)
                 ON DELETE CASCADE"
            );
        }

        $transaksiForeignKeyExists = false;
        foreach (array_keys($existingForeignKeys) as $key) {
            if (str_starts_with($key, 'transaksi:')) {
                $transaksiForeignKeyExists = true;
                break;
            }
        }
        if (!$transaksiForeignKeyExists) {
            $pdo->exec(
                "ALTER TABLE transaksi
                 ADD CONSTRAINT fk_transaksi_user
                 FOREIGN KEY (user_id) REFERENCES users(id)
                 ON DELETE CASCADE"
            );
        }
        $pdo->exec(
            "ALTER TABLE transaksi
             MODIFY jenis ENUM('income', 'expense') NOT NULL"
        );
    }

    $pdo->exec(
        "UPDATE transaksi
         SET jenis = CASE
            WHEN jenis = 'pemasukan' THEN 'income'
            WHEN jenis = 'pengeluaran' THEN 'expense'
            WHEN jenis = '' THEN 'expense'
            ELSE jenis
         END"
    );

    echo json_encode([
        'success' => true,
        'message' => 'Tabel diary, transaksi, dan todos berhasil disiapkan.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $error->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
