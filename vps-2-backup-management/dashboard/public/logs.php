<?php

declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

// Mengambil catatan log aktivitas sistem secara berurutan dari yang terbaru.
$query = '
    SELECT
        id,
        activity,
        description,
        status,
        created_at
    FROM logs
    ORDER BY created_at DESC
';

$stmt = $pdo->query($query);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Backup Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <aside class="sidebar">
        <h2>Backup<span>Manager</span></h2>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="customers.php">Pelanggan</a>
            <a href="backups.php">Riwayat Backup</a>
            <a href="schedules.php">Jadwal Backup</a>
            <a href="logs.php" class="active">Log Aktivitas</a>
        </nav>
        <div class="sidebar-footer">
            Backup Management System
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <h1>Log Aktivitas</h1>
                <p>Catatan aktivitas yang dilakukan pada sistem backup.</p>
            </div>
            <div class="admin-info">
                Administrator
            </div>
        </header>

        <section class="welcome">
            <h2>Manajemen Log Aktivitas</h2>
            <p>
                Halaman ini digunakan untuk memantau riwayat aktivitas
                dan rekam jejak operasional sistem backup secara real-time.
            </p>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Daftar Aktivitas Sistem</h2>
                <span>Total: <?= count($logs) ?> catatan</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Aktivitas</th>
                            <th>Deskripsi</th>
                            <th>Status</th>
                            <th>Waktu Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $index => $log): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars((string) $log['activity'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $log['description'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="status <?= htmlspecialchars((string) $log['status'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars(ucfirst((string) $log['status']), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars((string) $log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="empty-data">
                                    Belum ada aktivitas yang tercatat.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
