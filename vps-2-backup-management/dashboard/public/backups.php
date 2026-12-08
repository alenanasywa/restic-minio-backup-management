
<?php

declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

// Mengambil data riwayat backup beserta informasi pelanggan.
$stmt = $pdo->query(
    'SELECT
        backups.id,
        backups.backup_name,
        backups.snapshot_id,
        backups.status,
        backups.backup_size,
        backups.created_at,
        customers.customer_name
    FROM backups
    LEFT JOIN customers
        ON backups.customer_id = customers.id
    ORDER BY backups.created_at DESC'
);

$backups = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Backup - Backup Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <aside class="sidebar">
        <h2>Backup<span>Manager</span></h2>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="customers.php">Pelanggan</a>
            <a href="backups.php" class="active">Riwayat Backup</a>
            <a href="schedules.php">Jadwal Backup</a>
            <a href="logs.php">Log Aktivitas</a>
        </nav>
        <div class="sidebar-footer">
            Backup Management System
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Riwayat Backup</h1>
                <p>Informasi aktivitas pencadangan data pelanggan.</p>
            </div>
            <div class="admin-info">
                Administrator
            </div>
        </header>

        <section class="welcome">
            <h2>Manajemen Riwayat Backup</h2>
            <p>Halaman ini digunakan untuk melihat catatan pelaksanaan backup pada setiap pelanggan.</p>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Daftar Riwayat Backup</h2>
                <span>Total: <?= count($backups) ?> aktivitas</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Backup</th>
                            <th>Pelanggan</th>
                            <th>Snapshot ID</th>
                            <th>Status</th>
                            <th>Ukuran</th>
                            <th>Tanggal Backup</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($backups) > 0): ?>
                            <?php foreach ($backups as $index => $backup): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars((string) ($backup['backup_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($backup['customer_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) ($backup['snapshot_id'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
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
                                <td colspan="7" class="empty-data">Belum terdapat riwayat backup.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
