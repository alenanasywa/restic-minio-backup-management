
<?php

// Memuat konfigurasi koneksi database.
require_once __DIR__ . '/config.php';

// Membuat koneksi ke database.
$conn = new mysqli(
    DB_HOST,
    DB_USER,
    DB_PASS,
    DB_NAME
);

// Memeriksa koneksi database.
if ($conn->connect_error) {
    die("Koneksi database gagal.");
}

// Mengatur karakter database.
$conn->set_charset("utf8mb4");

// Mengambil data produk dari database.
$result = $conn->query("SELECT * FROM products");

// Memeriksa hasil query.
if (!$result) {
    die("Data produk gagal dimuat.");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Alena Store</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f6fb;
            color: #263238;
        }

        header {
            background: #243b67;
            color: white;
            padding: 30px 8%;
        }

        main {
            padding: 35px 8%;
        }

        .products {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(220px, 1fr)
            );
            gap: 20px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
        }

        .price {
            color: #2463eb;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <header>
        <h1>Alena Store</h1>
        <p>
            Temukan produk elektronik untuk kebutuhan
            sehari-hari.
        </p>
    </header>

    <main>
        <h2>Katalog Produk</h2>

        <div class="products">

            <?php while ($row = $result->fetch_assoc()) { ?>

                <div class="card">

                    <h3>
                        <?= htmlspecialchars($row['name']) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($row['description']) ?>
                    </p>

                    <p class="price">
                        Rp <?= number_format(
                            $row['price'],
                            0,
                            ',',
                            '.'
                        ) ?>
                    </p>

                </div>

            <?php } ?>

        </div>
    </main>

</body>
</html>

<?php
// Menutup koneksi database.
$conn->close();
?>

