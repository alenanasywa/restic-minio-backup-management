<?php

declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../app/config/database.php';

$scheduleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($scheduleId === false || $scheduleId === null || $scheduleId < 1) {
    $_SESSION['schedule_message'] = [
        'type' => 'error',
        'message' => 'ID jadwal tidak valid.',
    ];
    header('Location: schedules.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT *
     FROM schedules
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute(['id' => $scheduleId]);
$schedule = $stmt->fetch();

if (!$schedule) {
    $_SESSION['schedule_message'] = [
        'type' => 'error',
        'message' => 'Jadwal backup tidak ditemukan.',
    ];
    header('Location: schedules.php');
    exit;
}

$customers = $pdo->query(
    'SELECT id, customer_name
     FROM customers
     ORDER BY customer_name ASC'
)->fetchAll();

$dayNames = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

$csrfToken = htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jadwal Backup - Backup Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <aside class="sidebar">
        <h2>Backup<span>Manager</span></h2>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="customers.php">Pelanggan</a>
            <a href="backups.php">Riwayat Backup</a>
            <a href="schedules.php" class="active">Jadwal Backup</a>
            <a href="logs.php">Log Aktivitas</a>
        </nav>
        <div class="sidebar-footer">
            Backup Management System
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Edit Jadwal Backup</h1>
                <p>Ubah konfigurasi jadwal backup pelanggan.</p>
            </div>
            <div class="admin-info">
                Administrator
            </div>
        </header>

        <section class="welcome">
            <h2>Perubahan Jadwal Backup</h2>
            <p>Sesuaikan konfigurasi jadwal backup yang sudah terdaftar.</p>
        </section>

        <?php if (!empty($_SESSION['schedule_message'])): ?>
            <div class="alert error">
                <?= htmlspecialchars((string) ($_SESSION['schedule_message']['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php unset($_SESSION['schedule_message']); ?>
        <?php endif; ?>

        <section class="content-card">
            <div class="section-heading">
                <h2>Form Edit Jadwal</h2>
            </div>

            <form
                id="schedule-form"
                class="schedule-form"
                action="schedule-action.php"
                method="POST"
            >
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="schedule_id" value="<?= (int) $schedule['id'] ?>">

                <div class="form-group">
                    <label for="customer_id">Pilih Pelanggan</label>
                    <select id="customer_id" name="customer_id" required>
                        <?php foreach ($customers as $customer): ?>
                            <option
                                value="<?= (int) $customer['id'] ?>"
                                <?= (int) $customer['id'] === (int) $schedule['customer_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars((string) $customer['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="frequency">Frekuensi Backup</label>
                    <select id="frequency" name="frequency" required>
                        <option value="daily" <?= $schedule['frequency'] === 'daily' ? 'selected' : '' ?>>Harian</option>
                        <option value="weekly" <?= $schedule['frequency'] === 'weekly' ? 'selected' : '' ?>>Mingguan</option>
                        <option value="monthly" <?= $schedule['frequency'] === 'monthly' ? 'selected' : '' ?>>Bulanan</option>
                        <option value="interval" <?= $schedule['frequency'] === 'interval' ? 'selected' : '' ?>>Interval</option>
                    </select>
                </div>

                <div class="form-group" id="weekly-options">
                    <label for="day_of_week">Hari Backup</label>
                    <select id="day_of_week" name="day_of_week">
                        <?php foreach ($dayNames as $number => $day): ?>
                            <option
                                value="<?= $number ?>"
                                <?= (int) $schedule['day_of_week'] === $number ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="monthly-options">
                    <label for="day_of_month">Tanggal Backup</label>
                    <select id="day_of_month" name="day_of_month">
                        <?php for ($day = 1; $day <= 31; $day++): ?>
                            <option
                                value="<?= $day ?>"
                                <?= (int) $schedule['day_of_month'] === $day ? 'selected' : '' ?>
                            >
                                Tanggal <?= $day ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group" id="interval-options">
                    <label for="interval_value">Jarak Interval</label>
                    <input
                        type="number"
                        id="interval_value"
                        name="interval_value"
                        min="1"
                        max="365"
                        value="<?= htmlspecialchars((string) ($schedule['interval_value'] ?? 2), ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <select id="interval_unit" name="interval_unit">
                        <option value="days" <?= $schedule['interval_unit'] === 'days' ? 'selected' : '' ?>>Hari</option>
                        <option value="weeks" <?= $schedule['interval_unit'] === 'weeks' ? 'selected' : '' ?>>Minggu</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="schedule_time">Waktu Backup</label>
                    <input type="time" id="schedule_time" value="02:00" readonly>
                    <small>Backup dijalankan setiap pukul 02.00 WIB.</small>
                </div>

                <div class="form-group">
                    <label for="is_active">Status Jadwal</label>
                    <select id="is_active" name="is_active" required>
                        <option value="1" <?= !empty($schedule['is_active']) ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= empty($schedule['is_active']) ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="form-group form-full" id="cron-preview">
                    <label>Preview Konfigurasi Cron</label>
                    <div class="cron-preview-box">
                        <code id="cron-expression">0 2 * * *</code>
                        <p id="cron-description"></p>
                    </div>
                </div>

                <div class="form-group form-full form-actions">
                    <button type="submit" class="btn-primary">
                        Simpan Perubahan
                    </button>
                    <a href="schedules.php" class="btn-secondary">
                        Kembali
                    </a>
                </div>
            </form>
        </section>
    </main>

    <script>
        const frequencySelect = document.getElementById('frequency');
        const weeklyOptions = document.getElementById('weekly-options');
        const monthlyOptions = document.getElementById('monthly-options');
        const intervalOptions = document.getElementById('interval-options');

        const dayOfWeek = document.getElementById('day_of_week');
        const dayOfMonth = document.getElementById('day_of_month');
        const intervalValue = document.getElementById('interval_value');
        const intervalUnit = document.getElementById('interval_unit');

        const cronExpression = document.getElementById('cron-expression');
        const cronDescription = document.getElementById('cron-description');

        const dayNames = {
            '1': 'Senin',
            '2': 'Selasa',
            '3': 'Rabu',
            '4': 'Kamis',
            '5': 'Jumat',
            '6': 'Sabtu',
            '7': 'Minggu',
        };

        function updateCronPreview() {
            const frequency = frequencySelect.value;
            let expression = '0 2 * * *';
            let description = '';

            weeklyOptions.hidden = frequency !== 'weekly';
            monthlyOptions.hidden = frequency !== 'monthly';
            intervalOptions.hidden = frequency !== 'interval';

            if (frequency === 'daily') {
                description = 'Backup dijalankan setiap hari pukul 02.00 WIB.';
            } else if (frequency === 'weekly') {
                expression = `0 2 * * ${dayOfWeek.value}`;
                description = `Backup dijalankan setiap hari ${dayNames[dayOfWeek.value]} pukul 02.00 WIB.`;
            } else if (frequency === 'monthly') {
                expression = `0 2 ${dayOfMonth.value} * *`;
                description = `Backup dijalankan setiap tanggal ${dayOfMonth.value} pukul 02.00 WIB.`;
            } else if (frequency === 'interval') {
                const value = Math.max(1, Number(intervalValue.value) || 1);
                const unit = intervalUnit.value === 'days' ? 'hari' : 'minggu';
                description = `Scheduler melakukan pemeriksaan setiap hari pukul 02.00 WIB dan menjalankan backup setiap ${value} ${unit} sesuai perhitungan interval.`;
            }

            cronExpression.textContent = expression;
            cronDescription.textContent = description;
        }

        frequencySelect.addEventListener('change', updateCronPreview);
        dayOfWeek.addEventListener('change', updateCronPreview);
        dayOfMonth.addEventListener('change', updateCronPreview);
        intervalValue.addEventListener('input', updateCronPreview);
        intervalUnit.addEventListener('change', updateCronPreview);

        updateCronPreview();
    </script>
</body>
</html>
