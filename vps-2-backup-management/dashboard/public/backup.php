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

// Memvalidasi pilihan target backup.
$selectedCustomer = $_POST['customer'] ?? 'all';
$allowedCustomers = ['all', 'customer-a', 'customer-b', 'customer-c'];

if (!is_string($selectedCustomer) || !in_array($selectedCustomer, $allowedCustomers, true)) {
    $_SESSION['backup_message'] = [
        'type' => 'error',
        'message' => 'Pilihan customer untuk backup tidak valid.',
    ];

    header('Location: index.php');
    exit;
}

// Menjalankan wrapper backup melalui sudo.
$output = [];
$exitCode = 1;
$command = 'sudo -n /usr/local/sbin/backup-dashboard-runner';

if ($selectedCustomer !== 'all') {
    $command .= ' ' . escapeshellarg($selectedCustomer);
}

exec($command . ' 2>&1', $output, $exitCode);

// Mencatat hasil eksekusi ke log PHP.
error_log(
    'Backup Dashboard - Exit Code: ' . $exitCode .
    ' - Output: ' . implode("\n", $output)
);

// Mengimpor hasil backup dari file JSONL ke database.
$importedCount = 0;

try {
    require_once __DIR__ . '/../app/config/database.php';
    require_once __DIR__ . '/../app/includes/import-backup-results.php';

    $importResult = importBackupResults(
        $pdo,
        '/var/lib/backup-dashboard/backup-results.jsonl'
    );

    $importedCount = (int) ($importResult['imported'] ?? 0);

    error_log(
        'Backup Import - Imported: ' . $importedCount .
        ' - Skipped: ' . ($importResult['skipped'] ?? 0)
    );

    if ($exitCode === 0) {
        $_SESSION['backup_message'] = [
            'type' => 'success',
            'message' =>
                'Proses backup berhasil. ' .
                $importedCount .
                ' hasil backup baru berhasil dicatat ke database.',
        ];
    } else {
        $_SESSION['backup_message'] = [
            'type' => 'error',
            'message' =>
                'Proses backup mengalami kegagalan. ' .
                'Periksa status dan log backup untuk informasi lebih lanjut.',
        ];
    }
} catch (Throwable $e) {
    error_log('Backup Import Error: ' . $e->getMessage());

    $_SESSION['backup_message'] = [
        'type' => 'error',
        'message' =>
            'Proses pencatatan hasil backup ke database gagal. ' .
            'Silakan periksa log sistem.',
    ];
}

// Mencatat aktivitas backup ke tabel logs.
if (isset($pdo) && $pdo instanceof PDO) {
    $customerLabels = [
        'all' => 'Semua pelanggan',
        'customer-a' => 'Alena Store',
        'customer-b' => 'InnovaTech Solutions',
        'customer-c' => 'EduConnect',
    ];

    $targetLabel = $customerLabels[$selectedCustomer] ?? $selectedCustomer;
    $backupStatus = (($_SESSION['backup_message']['type'] ?? 'error') === 'success')
        ? 'success'
        : 'failed';

    $description =
        'Target: ' . $targetLabel .
        ' | Exit Code: ' . $exitCode .
        ' | Data baru: ' . $importedCount;

    try {
        $logStmt = $pdo->prepare(
            'INSERT INTO logs (activity, description, status)
             VALUES (:activity, :description, :status)'
        );

        $logStmt->execute([
            'activity' => 'Backup',
            'description' => $description,
            'status' => $backupStatus,
        ]);
    } catch (Throwable $logError) {
        error_log('Backup Activity Logging Error: ' . $logError->getMessage());
    }
}

header('Location: index.php');
exit;
