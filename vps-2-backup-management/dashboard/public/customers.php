<?php

declare(strict_types=1);

session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

// Mengambil seluruh data pelanggan yang terdaftar.
$stmt = $pdo->query(
    'SELECT
        id,
        customer_name,
        server_ip,
        source_path,
        created_at
    FROM customers
    ORDER BY id ASC'
);

$customers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - Backup Manager</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <aside class="sidebar">
        <h2>Backup<span>Manager</span></h2>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="customers.php" class="active">Pelanggan</a>
            <a href="backups.php">Riwayat Backup</a>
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
                <h1>Data Pelanggan</h1>
                <p>Informasi pelanggan yang terdaftar dalam sistem backup.</p>
            </div>
            <div class="admin-info">
                Administrator
            </div>
        </header>

        <section class="welcome">
            <h2>Manajemen Pelanggan</h2>
            <p>Halaman ini digunakan untuk melihat daftar pelanggan beserta informasi server dan direktori sumber datanya.</p>
        </section>

        <section class="content-card">
            <div class="section-heading">
                <h2>Daftar Pelanggan</h2>
                <span>Total: <?= count($customers) ?> pelanggan</span>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Pelanggan</th>
                            <th>IP Server</th>
                            <th>Direktori Sumber</th>
                            <th>Tanggal Terdaftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($customers) > 0): ?>
                            <?php foreach ($customers as $index => $customer): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= htmlspecialchars((string) $customer['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $customer['server_ip'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $customer['source_path'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $customer['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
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
    </main>
</body>
</html>
