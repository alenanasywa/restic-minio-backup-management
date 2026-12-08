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
    exit('Permintaan tidak valid. Silakan muat ulang halaman.');
}

// Mengarahkan kembali ke halaman jadwal dengan pesan flash.
function redirectWithMessage(string $type, string $message): never
{
    $_SESSION['schedule_message'] = [
        'type' => $type,
        'message' => $message,
    ];

    header('Location: schedules.php');
    exit;
}

try {
    require_once __DIR__ . '/../app/config/database.php';

    $action = (string) ($_POST['action'] ?? '');
    $scheduleId = null;
    $existingSchedule = null;

    // Mengambil jadwal yang ada untuk aksi selain tambah.
    if ($action !== 'add') {
        $scheduleId = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
        if ($scheduleId === false || $scheduleId === null || $scheduleId < 1) {
            redirectWithMessage('error', 'ID jadwal tidak valid.');
        }

        $scheduleStmt = $pdo->prepare(
            'SELECT
                schedules.id,
                schedules.customer_id,
                customers.customer_name
            FROM schedules
            JOIN customers
                ON schedules.customer_id = customers.id
            WHERE schedules.id = :schedule_id
            LIMIT 1'
        );

        $scheduleStmt->execute(['schedule_id' => $scheduleId]);
        $existingSchedule = $scheduleStmt->fetch();

        if (!$existingSchedule) {
            redirectWithMessage('error', 'Jadwal backup tidak ditemukan.');
        }
    }

    if ($action === 'toggle') {
        $newStatus = $_POST['status'] ?? '';
        if (!is_string($newStatus) || !in_array($newStatus, ['0', '1'], true)) {
            redirectWithMessage('error', 'Status jadwal tidak valid.');
        }

        $updateStmt = $pdo->prepare(
            'UPDATE schedules
             SET is_active = :status
             WHERE id = :schedule_id'
        );

        $updateStmt->execute([
            'status' => (int) $newStatus,
            'schedule_id' => $scheduleId,
        ]);

        $statusText = $newStatus === '1' ? 'Aktif' : 'Nonaktif';
        $message = 'Jadwal backup ' . $existingSchedule['customer_name'] . ' berhasil diubah menjadi ' . $statusText . '.';
        $logActivity = 'Ubah Status Jadwal';
        $logDescription = $message;
    } elseif ($action === 'delete') {
        $deleteStmt = $pdo->prepare('DELETE FROM schedules WHERE id = :schedule_id');
        $deleteStmt->execute(['schedule_id' => $scheduleId]);

        $message = 'Jadwal backup ' . $existingSchedule['customer_name'] . ' berhasil dihapus.';
        $logActivity = 'Hapus Jadwal';
        $logDescription = $message;
    } elseif ($action === 'add' || $action === 'edit') {
        $customerId = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT);
        if ($customerId === false || $customerId === null || $customerId < 1) {
            redirectWithMessage('error', 'Pelanggan yang dipilih tidak valid.');
        }

        $customerStmt = $pdo->prepare(
            'SELECT id, customer_name
             FROM customers
             WHERE id = :customer_id
             LIMIT 1'
        );

        $customerStmt->execute(['customer_id' => $customerId]);
        $customer = $customerStmt->fetch();

        if (!$customer) {
            redirectWithMessage('error', 'Data pelanggan tidak ditemukan.');
        }

        $frequency = $_POST['frequency'] ?? '';
        $allowedFrequencies = ['daily', 'weekly', 'monthly', 'interval'];
        if (!is_string($frequency) || !in_array($frequency, $allowedFrequencies, true)) {
            redirectWithMessage('error', 'Frekuensi backup tidak valid.');
        }

        $dayOfWeek = null;
        $dayOfMonth = null;
        $intervalValue = null;
        $intervalUnit = null;

        if ($frequency === 'weekly') {
            $dayOfWeek = filter_input(INPUT_POST, 'day_of_week', FILTER_VALIDATE_INT);
            if ($dayOfWeek === false || $dayOfWeek === null || $dayOfWeek < 1 || $dayOfWeek > 7) {
                redirectWithMessage('error', 'Pilihan hari backup tidak valid.');
            }
        }

        if ($frequency === 'monthly') {
            $dayOfMonth = filter_input(INPUT_POST, 'day_of_month', FILTER_VALIDATE_INT);
            if ($dayOfMonth === false || $dayOfMonth === null || $dayOfMonth < 1 || $dayOfMonth > 31) {
                redirectWithMessage('error', 'Tanggal backup tidak valid.');
            }
        }

        if ($frequency === 'interval') {
            $intervalValue = filter_input(INPUT_POST, 'interval_value', FILTER_VALIDATE_INT);
            $intervalUnit = $_POST['interval_unit'] ?? '';

            if ($intervalValue === false || $intervalValue === null || $intervalValue < 1 || $intervalValue > 365) {
                redirectWithMessage('error', 'Nilai interval harus antara 1 sampai 365.');
            }

            if (!is_string($intervalUnit) || !in_array($intervalUnit, ['days', 'weeks'], true)) {
                redirectWithMessage('error', 'Satuan interval tidak valid.');
            }
        }

        $isActive = $_POST['is_active'] ?? '';
        if (!is_string($isActive) || !in_array($isActive, ['0', '1'], true)) {
            redirectWithMessage('error', 'Status jadwal tidak valid.');
        }

        // Memastikan pelanggan tidak memiliki jadwal ganda.
        $duplicateStmt = $pdo->prepare(
            'SELECT id
             FROM schedules
             WHERE customer_id = :customer_id
               AND id != :schedule_id
             LIMIT 1'
        );

        $duplicateStmt->execute([
            'customer_id' => $customerId,
            'schedule_id' => $action === 'edit' ? $scheduleId : 0,
        ]);

        if ($duplicateStmt->fetch()) {
            redirectWithMessage('error', 'Pelanggan tersebut sudah memiliki jadwal backup.');
        }

        if ($action === 'add') {
            $saveStmt = $pdo->prepare(
                "INSERT INTO schedules (
                    customer_id,
                    schedule_time,
                    frequency,
                    day_of_week,
                    day_of_month,
                    interval_value,
                    interval_unit,
                    is_active
                ) VALUES (
                    :customer_id,
                    '02:00:00',
                    :frequency,
                    :day_of_week,
                    :day_of_month,
                    :interval_value,
                    :interval_unit,
                    :is_active
                )"
            );

            $message = 'Jadwal backup untuk ' . $customer['customer_name'] . ' berhasil ditambahkan.';
            $logActivity = 'Tambah Jadwal';
        } else {
            $saveStmt = $pdo->prepare(
                'UPDATE schedules
                 SET
                    customer_id = :customer_id,
                    frequency = :frequency,
                    day_of_week = :day_of_week,
                    day_of_month = :day_of_month,
                    interval_value = :interval_value,
                    interval_unit = :interval_unit,
                    is_active = :is_active
                 WHERE id = :schedule_id'
            );

            $message = 'Jadwal backup untuk ' . $customer['customer_name'] . ' berhasil diperbarui.';
            $logActivity = 'Edit Jadwal';
        }

        $saveParams = [
            'customer_id' => $customerId,
            'frequency' => $frequency,
            'day_of_week' => $dayOfWeek,
            'day_of_month' => $dayOfMonth,
            'interval_value' => $intervalValue,
            'interval_unit' => $intervalUnit,
            'is_active' => (int) $isActive,
        ];

        if ($action === 'edit') {
            $saveParams['schedule_id'] = $scheduleId;
        }

        $saveStmt->execute($saveParams);
        $logDescription = $message . ' Frekuensi: ' . $frequency . ' | Waktu: 02:00 WIB';
    } else {
        redirectWithMessage('error', 'Aksi pengelolaan jadwal tidak valid.');
    }

    // Mencatat aktivitas pengelolaan jadwal ke tabel logs.
    try {
        $logStmt = $pdo->prepare(
            'INSERT INTO logs (activity, description, status)
             VALUES (:activity, :description, :status)'
        );

        $logStmt->execute([
            'activity' => $logActivity,
            'description' => $logDescription,
            'status' => 'success',
        ]);
    } catch (Throwable $logError) {
        error_log('Schedule Activity Logging Error: ' . $logError->getMessage());
    }

    redirectWithMessage('success', $message);
} catch (Throwable $e) {
    error_log('Schedule Action Error: ' . $e->getMessage());

    redirectWithMessage('error', 'Terjadi kesalahan saat mengelola jadwal backup.');
}
