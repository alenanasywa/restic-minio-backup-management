<?php

declare(strict_types=1);

session_start();

// Memastikan administrator sudah login.
if (empty($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Akses ditolak. Silakan login sebagai administrator.');
}

// Memastikan permintaan menggunakan metode POST.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

// Memvalidasi token CSRF.
if (
    empty($_SESSION['csrf_token']) ||
    empty($_POST['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Silakan muat ulang halaman dashboard.');
}

// Mengarahkan kembali ke dashboard dengan pesan flash.
function redirectWithMessage(string $type, string $message): never
{
    $_SESSION['restore_message'] = [
        'type' => $type,
        'message' => $message,
    ];

    header('Location: index.php');
    exit;
}

// Memvalidasi ID backup dari formulir.
$backupId = filter_input(INPUT_POST, 'backup_id', FILTER_VALIDATE_INT);

if ($backupId === false || $backupId === null || $backupId < 1) {
    redirectWithMessage('error', 'Data backup yang dipilih tidak valid.');
}

try {
    require_once __DIR__ . '/../app/config/database.php';

    // Mengambil data backup dan customer dari database.
    $stmt = $pdo->prepare(
        'SELECT
            b.id,
            b.snapshot_id,
            b.status,
            c.id AS customer_id,
            c.customer_name
        FROM backups b
        INNER JOIN customers c
            ON c.id = b.customer_id
        WHERE b.id = :backup_id
        LIMIT 1'
    );

    $stmt->execute(['backup_id' => $backupId]);
    $backup = $stmt->fetch();

    if (!$backup) {
        redirectWithMessage('error', 'Data backup tidak ditemukan.');
    }

    // Hanya backup berstatus sukses dengan snapshot ID yang dapat dipulihkan.
    if ($backup['status'] !== 'success' || empty($backup['snapshot_id'])) {
        redirectWithMessage('error', 'Backup tidak tersedia untuk proses Restore.');
    }

    // Memetakan ID customer ke parameter direktori restore.
    $customerMap = [
        1 => 'customer-a',
        2 => 'customer-b',
        3 => 'customer-c',
    ];

    $customerId = (int) $backup['customer_id'];
    if (!isset($customerMap[$customerId])) {
        redirectWithMessage('error', 'Customer tidak dikenali.');
    }

    $customerTag = $customerMap[$customerId];
    $snapshotId = (string) $backup['snapshot_id'];

    // Memvalidasi format ID snapshot.
    if (!preg_match('/^[a-fA-F0-9]{8,64}$/', $snapshotId)) {
        redirectWithMessage('error', 'Format ID snapshot tidak valid.');
    }

    // Menjalankan runner restore melalui sudo.
    $command =
        'sudo -n /usr/local/sbin/restore-dashboard-runner ' .
        escapeshellarg($customerTag) . ' ' .
        escapeshellarg($snapshotId) . ' 2>&1';

    $output = [];
    $exitCode = 1;

    exec($command, $output, $exitCode);

    // Mencatat hasil eksekusi ke log PHP.
    error_log(
        'Restore Dashboard - Backup ID: ' . $backupId .
        ' - Customer: ' . $customerTag .
        ' - Exit Code: ' . $exitCode .
        ' - Output: ' . implode("\n", $output)
    );

    // Mencatat aktivitas restore ke tabel logs.
    $restoreStatus = ($exitCode === 0) ? 'success' : 'failed';
    $description =
        'Customer: ' . $backup['customer_name'] .
        ' | Backup ID: ' . $backupId .
        ' | Snapshot ID: ' . $snapshotId;

    try {
        $logStmt = $pdo->prepare(
            'INSERT INTO logs (activity, description, status)
             VALUES (:activity, :description, :status)'
        );

        $logStmt->execute([
            'activity' => 'Restore',
            'description' => $description,
            'status' => $restoreStatus,
        ]);
    } catch (Throwable $logError) {
        error_log('Restore Activity Logging Error: ' . $logError->getMessage());
    }

    if ($exitCode === 0) {
        redirectWithMessage(
            'success',
            'Proses Restore untuk ' . $backup['customer_name'] .
            ' berhasil. Hasil pemulihan tersimpan di server Management.'
        );
    }

    redirectWithMessage(
        'error',
        'Proses Restore mengalami kegagalan. Periksa log Restore untuk informasi lebih lanjut.'
    );
} catch (Throwable $e) {
    error_log('Restore Dashboard Error: ' . $e->getMessage());

    redirectWithMessage(
        'error',
        'Terjadi kesalahan saat memproses Restore. Silakan periksa log sistem.'
    );
}
