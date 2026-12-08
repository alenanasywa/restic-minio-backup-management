

<?php
require_once __DIR__ . '/config.php';

$conn = new mysqli(
    DB_HOST,
    DB_USER,
    DB_PASS,
    DB_NAME
);

if ($conn->connect_error) {
    die("Koneksi database gagal.");
}

$conn->set_charset("utf8mb4");

$result = $conn->query("SELECT * FROM services");

if (!$result) {
    die("Data layanan gagal ditampilkan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>InnovaTech Solutions</title>

    <style>
        body {
            font-family: Arial;
            margin: 0;
            color: #263238;
        }

        header {
            background: #123c46;
            color: white;
            padding: 65px 8%;
        }

        main {
            padding: 35px 8%;
        }

        .services {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card {
            background: #edf5f5;
            padding: 25px;
            border-radius: 12px;
        }

        footer {
            background: #123c46;
            color: white;
            padding: 20px 8%;
        }
    </style>
</head>

<body>

<header>
    <h1>InnovaTech Solutions</h1>
    <p>Solusi Teknologi untuk Mendukung Transformasi Digital.</p>
</header>

<main>
    <h2>Tentang Perusahaan</h2>

    <p>
        InnovaTech Solutions merupakan perusahaan simulasi
        yang bergerak di bidang teknologi informasi dan
        pengembangan infrastruktur digital.
    </p>

    <h2>Layanan Kami</h2>

    <div class="services">
        <?php while ($row = $result->fetch_assoc()) { ?>
            <div class="card">
                <h3><?= htmlspecialchars($row['name']) ?></h3>
                <p><?= htmlspecialchars($row['description']) ?></p>
            </div>
        <?php } ?>
    </div>
</main>

<footer>
    <p>© 2026 InnovaTech Solutions</p>
</footer>

</body>
</html>

<?php
$conn->close();
?>
