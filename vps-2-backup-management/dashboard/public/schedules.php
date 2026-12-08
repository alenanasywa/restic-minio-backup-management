<?php

declare(strict_types=1);

session_start();

// Membuat token CSRF jika belum tersedia.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

// Mengambil daftar pelanggan untuk pilihan form jadwal backup.
$customers = $pdo->query(
    'SELECT id, customer_name
     FROM customers
     ORDER BY customer_name ASC'
)->fetchAll();

// Mengambil seluruh jadwal backup beserta nama pelanggan.
$schedules = $pdo->query(
    'SELECT
        schedules.id,
        schedules.customer_id,
        schedules.schedule_time,
        schedules.frequency,
        schedules.day_of_week,
        schedules.day_of_month,
        schedules.interval_value,
        schedules.interval_unit,
        schedules.is_active,
        schedules.created_at,
        customers.customer_name
    FROM schedules
    LEFT JOIN customers
        ON schedules.customer_id = customers.id
    ORDER BY schedules.schedule_time ASC'
)->fetchAll();

$frequencyLabels = [
    'daily' => 'Harian',
    'weekly' => 'Mingguan',
    'monthly' => 'Bulanan',
    'interval' => 'Interval',
];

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
    <title>Jadwal Backup - Backup Manager</title>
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
                <h1>Jadwal Backup</h1>
                <p>Daftar jadwal backup pelanggan yang telah terdaftar.</p>
            </div>
            <div class="admin-info">
                Administrator
            </div>
        </header>

        <section class="welcome">
            <h2>Manajemen Jadwal Backup</h2>
            <p>
                Halaman ini digunakan untuk melihat waktu dan status
                pelaksanaan backup otomatis bagi setiap pelanggan.
            </p>
        </section>

        <?php if (!empty($_SESSION['schedule_message'])): ?>
            <?php
            $flash = $_SESSION['schedule_message'];
            unset($_SESSION['schedule_message']);
            $alertClass = ($flash['type'] ?? '') === 'success' ? 'success' : 'error';
            ?>
            <div class="alert <?= $alertClass ?>">
                <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="content-card">
            <div class="section-heading">
                <h2>Tambah Jadwal Backup</h2>
            </div>

            <form
                id="schedule-form"
                class="schedule-form"
                action="schedule-action.php"
                method="POST"
            >
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="customer_id">Pilih Pelanggan</label>
                    <select id="customer_id" name="customer_id" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= (int) $customer['id'] ?>">
                                <?= htmlspecialchars((string) $customer['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="frequency">Frekuensi Backup</label>
                    <select id="frequency" name="frequency" required>
                        <option value="daily">Harian</option>
                        <option value="weekly">Mingguan</option>
                        <option value="monthly">Bulanan</option>
                        <option value="interval">Interval</option>
                    </select>
                </div>

                <div class="form-group" id="weekly-options" hidden>
                    <label for="day_of_week">Hari Backup</label>
                    <select id="day_of_week" name="day_of_week">
                        <?php foreach ($dayNames as $number => $day): ?>
                            <option value="<?= $number ?>">
                                <?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="monthly-options" hidden>
                    <label for="day_of_month">Tanggal Backup</label>
                    <select id="day_of_month" name="day_of_month">
                        <?php for ($day = 1; $day <= 31; $day++): ?>
                            <option value="<?= $day ?>">Tanggal <?= $day ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group" id="interval-options" hidden>
                    <label for="interval_value">Jarak Interval</label>
                    <input
                        type="number"
                        id="interval_value"
                        name="interval_value"
                        min="1"
                        value="2"
                    >
                    <select id="interval_unit" name="interval_unit">
                        <option value="days">Hari</option>
                        <option value="weeks">Minggu</option>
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
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>

                <div class="form-group form-full" id="cron-preview">
                    <label>Preview Konfigurasi Cron</label>
                    <div class="cron-preview-box">
                        <code id="cron-expression">0 2 * * *</code>
                        <p id="cron-description">
                            Backup dijalankan setiap hari pukul 02.00 WIB.
                        </p>
                    </div>
                </div>

                <div class="form-group form-full form-actions">
                    <button type="submit" class="btn-primary">
                        Simpan Jadwal
                    </button>
                </div>
            </form>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Daftar Jadwal Backup</h2>
                <span>Total: <?= count($schedules) ?> jadwal</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Pelanggan</th>
                            <th>Frekuensi</th>
                            <th>Waktu Backup</th>
                            <th>Status Jadwal</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($schedules) > 0): ?>
                            <?php foreach ($schedules as $index => $schedule): ?>
                                <?php
                                $freqKey = (string) ($schedule['frequency'] ?? '');
                                $freqText = $frequencyLabels[$freqKey] ?? '-';
                                $freqDetail = '';

                                if ($freqKey === 'weekly') {
                                    $dayKey = (int) ($schedule['day_of_week'] ?? 0);
                                    $freqDetail = ' (' . ($dayNames[$dayKey] ?? '-') . ')';
                                } elseif ($freqKey === 'monthly') {
                                    $freqDetail = ' (Tanggal ' . (int) ($schedule['day_of_month'] ?? 0) . ')';
                                } elseif ($freqKey === 'interval') {
                                    $unitLabel = ($schedule['interval_unit'] ?? '') === 'days' ? 'hari' : 'minggu';
                                    $freqDetail = ' (Setiap ' . (int) ($schedule['interval_value'] ?? 0) . ' ' . $unitLabel . ')';
                                }

                                $isActive = !empty($schedule['is_active']);
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars((string) ($schedule['customer_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($freqText . $freqDetail, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $schedule['schedule_time'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ($isActive): ?>
                                            <span class="status success">Aktif</span>
                                        <?php else: ?>
                                            <span class="status failed">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars((string) $schedule['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <div class="schedule-actions">
                                            <a
                                                href="schedule-edit.php?id=<?= (int) $schedule['id'] ?>"
                                                class="btn-primary"
                                            >
                                                Edit
                                            </a>

                                            <form action="schedule-action.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="schedule_id" value="<?= (int) $schedule['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $isActive ? '0' : '1' ?>">
                                                <button type="submit" class="btn-secondary">
                                                    <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                </button>
                                            </form>

                                            <form
                                                action="schedule-action.php"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus jadwal backup ini?');"
                                            >
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="schedule_id" value="<?= (int) $schedule['id'] ?>">
                                                <button type="submit" class="btn-danger">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-data">
                                    Belum ada jadwal backup.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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

        function updateFrequencyOptions() {
            const frequency = frequencySelect.value;

            weeklyOptions.hidden = frequency !== 'weekly';
            monthlyOptions.hidden = frequency !== 'monthly';
            intervalOptions.hidden = frequency !== 'interval';

            updateCronPreview();
        }

        function updateCronPreview() {
            const frequency = frequencySelect.value;
            let expression = '0 2 * * *';
            let description = '';

            if (frequency === 'daily') {
                description = 'Backup dijalankan setiap hari pukul 02.00 WIB.';
            } else if (frequency === 'weekly') {
                const day = dayOfWeek.value;
                expression = `0 2 * * ${day}`;
                description = `Backup dijalankan setiap hari ${dayNames[day]} pukul 02.00 WIB.`;
            } else if (frequency === 'monthly') {
                const date = dayOfMonth.value;
                expression = `0 2 ${date} * *`;
                description = `Backup dijalankan setiap tanggal ${date} pukul 02.00 WIB.`;
            } else if (frequency === 'interval') {
                const value = Math.max(1, Number(intervalValue.value) || 1);
                const unitName = intervalUnit.value === 'days' ? 'hari' : 'minggu';
                description = `Cron melakukan pemeriksaan setiap hari pukul 02.00 WIB. Scheduler akan menjalankan backup setiap ${value} ${unitName} sesuai perhitungan interval.`;
            }

            cronExpression.textContent = expression;
            cronDescription.textContent = description;
        }

        frequencySelect.addEventListener('change', updateFrequencyOptions);
        dayOfWeek.addEventListener('change', updateCronPreview);
        dayOfMonth.addEventListener('change', updateCronPreview);
        intervalValue.addEventListener('input', updateCronPreview);
        intervalUnit.addEventListener('change', updateCronPreview);

        updateFrequencyOptions();
    </script>
</body>
</html>
