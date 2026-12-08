<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('posix_geteuid') || posix_geteuid() !== 0) {
    fwrite(STDERR, "Scheduler harus dijalankan sebagai root.\n");
    exit(1);
}

require_once '/var/www/backup-dashboard/app/config/database.php';

// Mode simulasi: hanya memeriksa jadwal tanpa menjalankan backup.
$dryRun = in_array('--dry-run', $argv ?? [], true);

// Mencatat aktivitas scheduler ke file log.
function schedulerLog(string $message): void
{
    $logFile = '/var/log/restic/backup-scheduler.log';
    $timestamp = date('Y-m-d H:i:s');

    file_put_contents(
        $logFile,
        "[{$timestamp}] {$message}\n",
        FILE_APPEND | LOCK_EX
    );
}

// Mencatat aktivitas scheduler ke tabel logs.
function writeSchedulerActivityLog(
    PDO $pdo,
    string $description,
    string $status
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO logs (activity, description, status)
             VALUES (:activity, :description, :status)'
        );

        $stmt->execute([
            'activity' => 'Backup Otomatis',
            'description' => $description,
            'status' => $status,
        ]);
    } catch (Throwable $logError) {
        schedulerLog('Gagal mencatat aktivitas backup otomatis: ' . $logError->getMessage());
    }
}

// Memeriksa apakah jadwal backup sudah jatuh tempo.
function isScheduleDue(array $schedule, DateTimeImmutable $now): bool
{
    $scheduleTime = (string) $schedule['schedule_time'];

    if ($now->format('H:i:s') < $scheduleTime) {
        return false;
    }

    $timezone = new DateTimeZone('Asia/Jakarta');

    switch ($schedule['frequency']) {
        case 'daily':
            return true;

        case 'weekly':
            return (int) $now->format('N') === (int) $schedule['day_of_week'];

        case 'monthly':
            return (int) $now->format('j') === (int) $schedule['day_of_month'];

        case 'interval':
            $intervalValue = (int) $schedule['interval_value'];
            $intervalUnit = (string) $schedule['interval_unit'];

            if ($intervalValue < 1) {
                return false;
            }

            $anchorValue = (string) ($schedule['updated_at'] ?: $schedule['created_at']);
            $anchor = new DateTimeImmutable($anchorValue, $timezone);
            $anchorDate = $anchor->setTime(0, 0, 0);
            $currentDate = $now->setTime(0, 0, 0);

            if ($currentDate < $anchorDate) {
                return false;
            }

            $daysElapsed = (int) $anchorDate->diff($currentDate)->format('%a');

            if ($intervalUnit === 'days') {
                return $daysElapsed % $intervalValue === 0;
            }

            if ($intervalUnit === 'weeks') {
                $intervalDays = $intervalValue * 7;
                return $daysElapsed % $intervalDays === 0;
            }

            return false;

        default:
            return false;
    }
}

// Menentukan waktu acuan eksekusi jadwal.
function getScheduledFor(array $schedule, DateTimeImmutable $now): string
{
    return $now->format('Y-m-d') . ' ' . $schedule['schedule_time'];
}

// Mengklaim eksekusi jadwal agar tidak berjalan ganda pada slot waktu yang sama.
function claimScheduleExecution(
    PDO $pdo,
    int $scheduleId,
    string $scheduledFor
): bool {
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO schedule_executions (
                schedule_id,
                scheduled_for,
                started_at,
                status
            ) VALUES (
                :schedule_id,
                :scheduled_for,
                :started_at,
                'running'
            )"
        );

        $stmt->execute([
            'schedule_id' => $scheduleId,
            'scheduled_for' => $scheduledFor,
            'started_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return false;
        }

        throw $e;
    }
}

// Memperbarui status akhir catatan eksekusi jadwal.
function finishScheduleExecution(
    PDO $pdo,
    int $scheduleId,
    string $scheduledFor,
    string $status,
    string $output
): void {
    $stmt = $pdo->prepare(
        'UPDATE schedule_executions
         SET
            finished_at = :finished_at,
            status = :status,
            output = :output
         WHERE schedule_id = :schedule_id
           AND scheduled_for = :scheduled_for'
    );

    $stmt->execute([
        'finished_at' => date('Y-m-d H:i:s'),
        'status' => $status,
        'output' => $output,
        'schedule_id' => $scheduleId,
        'scheduled_for' => $scheduledFor,
    ]);
}

// Memetakan ID pelanggan ke parameter skrip backup.
function getCustomerBackupKey(int $customerId): string
{
    $customerMap = [
        1 => 'customer-a',
        2 => 'customer-b',
        3 => 'customer-c',
    ];

    if (!isset($customerMap[$customerId])) {
        throw new RuntimeException(
            "ID pelanggan tidak memiliki pemetaan backup: {$customerId}"
        );
    }

    return $customerMap[$customerId];
}

// Menjalankan skrip backup pelanggan dan mengimpor hasilnya ke database.
function executeCustomerBackup(PDO $pdo, int $customerId): array
{
    if (!function_exists('exec')) {
        throw new RuntimeException('Fungsi exec() tidak tersedia pada PHP CLI.');
    }

    $customerKey = getCustomerBackupKey($customerId);
    $script = '/usr/local/bin/backup-customers.sh';
    $command = escapeshellarg($script) . ' ' . escapeshellarg($customerKey) . ' 2>&1';

    $output = [];
    $exitCode = 0;

    exec($command, $output, $exitCode);

    require_once '/var/www/backup-dashboard/app/includes/import-backup-results.php';

    $importResult = importBackupResults(
        $pdo,
        '/var/lib/backup-dashboard/backup-results.jsonl'
    );

    return [
        'exit_code' => $exitCode,
        'output' => implode("\n", $output),
        'imported' => $importResult['imported'],
        'skipped' => $importResult['skipped'],
    ];
}

// Proses utama scheduler.
try {
    $stmt = $pdo->query(
        'SELECT
            s.id,
            s.customer_id,
            c.customer_name,
            s.frequency,
            s.schedule_time,
            s.day_of_week,
            s.day_of_month,
            s.interval_value,
            s.interval_unit,
            s.created_at,
            s.updated_at
        FROM schedules s
        JOIN customers c
            ON c.id = s.customer_id
        WHERE s.is_active = 1
        ORDER BY s.id ASC'
    );

    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));

    echo "Pemeriksaan Jadwal Backup\n";
    echo 'Waktu: ' . $now->format('Y-m-d H:i:s') . " WIB\n";
    echo 'Jumlah jadwal aktif: ' . count($schedules) . "\n";

    if ($dryRun) {
        echo "Mode: DRY RUN (simulasi)\n";
    }

    echo "\n";

    foreach ($schedules as $schedule) {
        $scheduleId = (int) $schedule['id'];
        $customerId = (int) $schedule['customer_id'];

        echo "ID Jadwal: {$scheduleId}\n";
        echo "Pelanggan: {$schedule['customer_name']}\n";
        echo "Frekuensi: {$schedule['frequency']}\n";
        echo "Waktu: {$schedule['schedule_time']}\n";

        if (!isScheduleDue($schedule, $now)) {
            echo "Status: Belum waktunya\n";
            echo "-----------------------------\n";
            continue;
        }

        $scheduledFor = getScheduledFor($schedule, $now);

        if ($dryRun) {
            echo "Status: Siap dijalankan (simulasi)\n";
            echo "Backup tidak dijalankan.\n";
            echo "-----------------------------\n";
            continue;
        }

        if (!claimScheduleExecution($pdo, $scheduleId, $scheduledFor)) {
            echo "Status: Sudah pernah diproses\n";
            echo "-----------------------------\n";
            continue;
        }

        try {
            $result = executeCustomerBackup($pdo, $customerId);
            $status = $result['exit_code'] === 0 ? 'success' : 'failed';

            $output = "Exit code: {$result['exit_code']}\n";
            $output .= "Data baru: {$result['imported']}\n";
            $output .= "Data dilewati: {$result['skipped']}\n";
            $output .= $result['output'];

            finishScheduleExecution($pdo, $scheduleId, $scheduledFor, $status, $output);

            $description =
                'Pelanggan: ' . $schedule['customer_name'] .
                ' | Jadwal ID: ' . $scheduleId .
                ' | Frekuensi: ' . $schedule['frequency'] .
                ' | Data baru: ' . $result['imported'] .
                ' | Data dilewati: ' . $result['skipped'];

            writeSchedulerActivityLog($pdo, $description, $status);

            echo "Status backup: {$status}\n";
            echo "Data baru diimpor: {$result['imported']}\n";
            echo "Data dilewati: {$result['skipped']}\n";

            schedulerLog(
                "Pelanggan {$schedule['customer_name']}: {$status}. " .
                "Data baru: {$result['imported']}, " .
                "dilewati: {$result['skipped']}."
            );
        } catch (Throwable $e) {
            $errorMessage = $e->getMessage();

            finishScheduleExecution($pdo, $scheduleId, $scheduledFor, 'failed', $errorMessage);

            $description =
                'Pelanggan: ' . $schedule['customer_name'] .
                ' | Jadwal ID: ' . $scheduleId .
                ' | Frekuensi: ' . $schedule['frequency'] .
                ' | Keterangan: ' . $errorMessage;

            writeSchedulerActivityLog($pdo, $description, 'failed');

            echo "Status backup: failed\n";
            echo "Keterangan: {$errorMessage}\n";

            schedulerLog("Pelanggan {$schedule['customer_name']} gagal: {$errorMessage}");
        }

        echo "-----------------------------\n";
    }

    schedulerLog('Pemeriksaan jadwal selesai. Jumlah jadwal aktif: ' . count($schedules));
} catch (Throwable $e) {
    schedulerLog('Kesalahan scheduler: ' . $e->getMessage());
    fwrite(STDERR, 'Kesalahan scheduler: ' . $e->getMessage() . "\n");
    exit(1);
}
