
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

$result = $conn->query(
    "SELECT * FROM announcements ORDER BY published_at DESC"
);

if (!$result) {
    die("Data pengumuman gagal ditampilkan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduConnect Portal</title>

    <style>
        body {
            font-family: Arial;
            margin: 0;
            background: #f5f7fa;
            color: #263238;
        }

        header {
            background: #7046a8;
            color: white;
            padding: 35px 8%;
        }

        main {
            padding: 35px 8%;
        }

        .announcement {
            background: white;
            padding: 22px;
            margin-bottom: 18px;
            border-left: 5px solid #7046a8;
            border-radius: 8px;
        }

        .date {
            color: #7046a8;
            font-size: 13px;
        }
    </style>
</head>

<body>

<header>
    <h1>EduConnect</h1>
    <p>Portal Informasi dan Kegiatan Pendidikan</p>
</header>

<main>
    <h2>Pengumuman Terbaru</h2>

    <?php while ($row = $result->fetch_assoc()) { ?>
        <div class="announcement">
            <h3><?= htmlspecialchars($row['title']) ?></h3>

            <p><?= htmlspecialchars($row['content']) ?></p>

            <span class="date">
                <?= htmlspecialchars($row['published_at']) ?>
            </span>
        </div>
    <?php } ?>
</main>

</body>
</html>

<?php
$conn->close();
?>

