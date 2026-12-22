<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/../komponen/auth.php';
requireLoginJson();

$currentUser = userLogin();
$userId = (int) $currentUser['id'];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function readJsonBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

try {
    if ($method === 'GET') {
        $month = trim((string) ($_GET['bulan'] ?? ''));
        if ($month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Format bulan tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($month !== '') {
            $statement = $pdo->prepare(
                'SELECT * FROM transaksi
                 WHERE user_id = ? AND DATE_FORMAT(tanggal, "%Y-%m") = ?
                 ORDER BY tanggal DESC, id DESC'
            );
            $statement->execute([$userId, $month]);
        } else {
            $statement = $pdo->prepare(
                'SELECT * FROM transaksi WHERE user_id = ? ORDER BY tanggal DESC, id DESC'
            );
            $statement->execute([$userId]);
        }
        $data = $statement->fetchAll();

        if ($month !== '') {
            $summaryStatement = $pdo->prepare(
                "SELECT
                    COALESCE(SUM(CASE WHEN jenis = 'income' THEN nominal ELSE 0 END), 0) AS income,
                    COALESCE(SUM(CASE WHEN jenis = 'expense' THEN nominal ELSE 0 END), 0) AS expense
                 FROM transaksi
                 WHERE user_id = ? AND DATE_FORMAT(tanggal, \"%Y-%m\") = ?"
            );
            $summaryStatement->execute([$userId, $month]);
        } else {
            $summaryStatement = $pdo->prepare(
                "SELECT
                    COALESCE(SUM(CASE WHEN jenis = 'income' THEN nominal ELSE 0 END), 0) AS income,
                    COALESCE(SUM(CASE WHEN jenis = 'expense' THEN nominal ELSE 0 END), 0) AS expense
                 FROM transaksi
                 WHERE user_id = ?"
            );
            $summaryStatement->execute([$userId]);
        }
        $summary = $summaryStatement->fetch();
        $income = (float) ($summary['income'] ?? 0);
        $expense = (float) ($summary['expense'] ?? 0);

        echo json_encode([
            'success' => true,
            'data' => $data,
            'summary' => [
                'income' => $income,
                'expense' => $expense,
                'balance' => $income - $expense,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        $body = readJsonBody();
        $jenis = strtolower(trim((string) ($body['jenis'] ?? '')));
        if ($jenis === 'pemasukan') {
            $jenis = 'income';
        }
        if (in_array($jenis, ['pengeluaran', 'expense'], true)) {
            $jenis = 'expense';
        }
        $nominal = (float) ($body['nominal'] ?? 0);
        $tanggal = (string) ($body['tanggal'] ?? '');
        $keterangan = trim((string) ($body['keterangan'] ?? ''));
        if (!in_array($jenis, ['income', 'expense'], true) || $nominal <= 0 || $tanggal === '' || $keterangan === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Data transaksi tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'INSERT INTO transaksi (user_id, jenis, nominal, tanggal, keterangan) VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $jenis, $nominal, $tanggal, $keterangan]);
        echo json_encode(['success' => true, 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        $body = readJsonBody();
        $id = (int) ($body['id'] ?? 0);
        if ($id < 1) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID transaksi tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare('DELETE FROM transaksi WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak didukung.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
