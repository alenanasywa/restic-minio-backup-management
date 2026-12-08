<?php

declare(strict_types=1);

session_start();

// Memeriksa autentikasi administrator.
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Membuat token CSRF jika belum tersedia.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../app/config/database.php';

// Mengambil ringkasan statistik dashboard.
$totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$totalSuccess = (int) $pdo->query("SELECT COUNT(*) FROM backups WHERE status = 'success'")->fetchColumn();
$totalFailed = (int) $pdo->query("SELECT COUNT(*) FROM backups WHERE status = 'failed'")->fetchColumn();
$totalSchedules = (int) $pdo->query('SELECT COUNT(*) FROM schedules WHERE is_active = 1')->fetchColumn();

// Mengambil lima riwayat backup terbaru.
$recentBackups = $pdo->query(
    'SELECT
        backups.backup_name,
        backups.status,
        backups.backup_size,
        backups.created_at,
        customers.customer_name
    FROM backups
    LEFT JOIN customers
        ON backups.customer_id = customers.id
    ORDER BY backups.created_at DESC
    LIMIT 5'
)->fetchAll();

// Mengambil status backup terakhir setiap pelanggan.
$customerBackupStatuses = $pdo->query(
    'SELECT
        c.id AS customer_id,
        c.customer_name,
        b.status,
        b.backup_size,
        b.created_at,
        b.snapshot_id
    FROM customers c
    LEFT JOIN backups b
        ON b.id = (
            SELECT b2.id
            FROM backups b2
            WHERE b2.customer_id = c.id
            ORDER BY b2.created_at DESC, b2.id DESC
            LIMIT 1
        )
    ORDER BY c.id'
)->fetchAll();

// Pemetaan ID pelanggan ke parameter skrip backup.
$customerBackupParameters = [
    1 => 'customer-a',
    2 => 'customer-b',
    3 => 'customer-c',
];

// Mengambil daftar backup sukses yang tersedia untuk proses restore.
$availableRestoreBackups = $pdo->query(
    "SELECT
        b.id AS backup_id,
        b.backup_name,
        b.snapshot_id,
        b.created_at,
        c.customer_name
    FROM backups b
    INNER JOIN customers c
        ON c.id = b.customer_id
    WHERE b.status = 'success'
        AND b.snapshot_id IS NOT NULL
        AND b.snapshot_id <> ''
    ORDER BY b.created_at DESC"
)->fetchAll();

$csrfToken = htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Management Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <aside class="sidebar">
        <h2>Backup<span>Manager</span></h2>
        <nav>
            <a href="index.php" class="active">Dashboard</a>
            <a href="customers.php">Pelanggan</a>
            <a href="backups.php">Riwayat Backup</a>
            <a href="schedules.php">Jadwal Backup</a>
            <a href="logs.php">Log Aktivitas</a>
        </nav>
        <div class="sidebar-footer">
            Backup Management System
        </div>
    </aside>

    <main class="main-content">
        <?php if (!empty($_SESSION['backup_message'])): ?>
            <?php
            $flash = $_SESSION['backup_message'];
            unset($_SESSION['backup_message']);
            $isSuccess = ($flash['type'] ?? '') === 'success';
            ?>
            <div style="margin-bottom: 18px; padding: 12px 16px; border-radius: 8px; font-weight: 500; background: <?= $isSuccess ? '#dcfce7' : '#fee2e2' ?>; color: <?= $isSuccess ? '#166534' : '#991b1b' ?>; border: 1px solid <?= $isSuccess ? '#86efac' : '#fca5a5' ?>;">
                <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['restore_message'])): ?>
            <?php
            $restoreFlash = $_SESSION['restore_message'];
            unset($_SESSION['restore_message']);
            $isRestoreSuccess = ($restoreFlash['type'] ?? '') === 'success';
            ?>
            <div style="margin-bottom: 18px; padding: 12px 16px; border-radius: 8px; font-weight: 500; background: <?= $isRestoreSuccess ? '#dcfce7' : '#fee2e2' ?>; color: <?= $isRestoreSuccess ? '#166534' : '#991b1b' ?>; border: 1px solid <?= $isRestoreSuccess ? '#86efac' : '#fca5a5' ?>;">
                <?= htmlspecialchars((string) ($restoreFlash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <header class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Ringkasan pengelolaan backup dan restore</p>
            </div>
            <div class="admin-info" style="display: flex; align-items: center; gap: 12px;">
                <span>Administrator</span>
                <a href="logout.php" style="padding: 6px 12px; background: #ef4444; color: #ffffff; border-radius: 6px; text-decoration: none; font-size: 0.875rem; font-weight: 500;">Logout</a>
            </div>
        </header>

        <section class="welcome">
            <h2>Selamat Datang!</h2>
            <p>Pantau aktivitas backup pelanggan melalui dashboard manajemen terpusat.</p>

            <form action="backup.php" method="POST" class="backup-action">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="customer" value="all">
                <button type="submit" class="btn-primary">
                    Backup All
                </button>
            </form>
        </section>

        <section class="statistics">
            <div class="stat-card">
                <p>Total Pelanggan</p>
                <h2><?= $totalCustomers ?></h2>
                <span>Data pelanggan terdaftar</span>
            </div>
            <div class="stat-card">
                <p>Backup Berhasil</p>
                <h2><?= $totalSuccess ?></h2>
                <span>Total backup sukses</span>
            </div>
            <div class="stat-card">
                <p>Backup Gagal</p>
                <h2><?= $totalFailed ?></h2>
                <span>Total backup gagal</span>
            </div>
            <div class="stat-card">
                <p>Jadwal Aktif</p>
                <h2><?= $totalSchedules ?></h2>
                <span>Jadwal backup berjalan</span>
            </div>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Riwayat Backup Terbaru</h2>
                <a href="backups.php">Lihat Semua</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Backup</th>
                            <th>Pelanggan</th>
                            <th>Status</th>
                            <th>Ukuran</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recentBackups) > 0): ?>
                            <?php foreach ($recentBackups as $backup): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($backup['backup_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($backup['customer_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="status <?= htmlspecialchars((string) $backup['status'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(ucfirst((string) $backup['status']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($backup['backup_size'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $backup['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-data">Belum terdapat riwayat backup.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Status Backup Pelanggan</h2>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nama Pelanggan</th>
                            <th>Status Terakhir</th>
                            <th>Ukuran Backup</th>
                            <th>Waktu Backup Terakhir</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customerBackupStatuses) > 0): ?>
                            <?php foreach ($customerBackupStatuses as $customer): ?>
                                <?php
                                $customerParam = $customerBackupParameters[(int) ($customer['customer_id'] ?? 0)] ?? null;
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($customer['customer_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ($customer['status'] !== null): ?>
                                            <span class="status <?= htmlspecialchars((string) $customer['status'], ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars(ucfirst((string) $customer['status']), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="status">Belum Ada Backup</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $customer['backup_size'] !== null
                                            ? number_format((int) $customer['backup_size']) . ' bytes'
                                            : '-' ?>
                                    </td>
                                    <td><?= htmlspecialchars((string) ($customer['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ($customerParam !== null): ?>
                                            <form action="backup.php" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="customer" value="<?= htmlspecialchars($customerParam, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn-primary">
                                                    Backup
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-data">Belum terdapat data pelanggan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Restore Backup Pelanggan</h2>
            </div>

            <p style="margin-bottom: 18px; color: #64748b;">
                Pilih data backup yang ingin dipulihkan ke direktori pemulihan.
            </p>

            <form action="restore.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                <div style="margin-bottom: 18px;">
                    <label for="backup_id" style="display: block; margin-bottom: 8px; font-weight: 500;">
                        Pilih Data Backup
                    </label>
                    <select
                        name="backup_id"
                        id="backup_id"
                        required
                        style="width: 100%; max-width: 600px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px;"
                    >
                        <option value="">-- Pilih Backup --</option>
                        <?php foreach ($availableRestoreBackups as $restoreBackup): ?>
                            <?php
                            $optionLabel = sprintf(
                                '%s - %s - %s',
                                (string) $restoreBackup['customer_name'],
                                (string) $restoreBackup['backup_name'],
                                (string) $restoreBackup['created_at']
                            );
                            ?>
                            <option value="<?= (int) $restoreBackup['backup_id'] ?>">
                                <?= htmlspecialchars($optionLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (count($availableRestoreBackups) > 0): ?>
                    <button
                        type="submit"
                        class="btn-primary"
                        onclick="return confirm('Apakah Anda yakin ingin menjalankan proses Restore untuk backup yang dipilih?')"
                    >
                        Restore
                    </button>
                <?php else: ?>
                    <p class="empty-data">
                        Belum terdapat data backup yang tersedia untuk Restore.
                    </p>
                <?php endif; ?>
            </form>
        </section>
    </main>
</body>
</html>
