<?php
// Zona waktu
date_default_timezone_set('Asia/Jakarta');

// Include koneksi dan fungsi global
include "_Config/Connection.php";
include "_Config/GlobalFunction.php";
require_once __DIR__ . '/vendor/phpqrcode/qrlib.php';

// Validasi input GET
if (empty($_GET['id']) || empty($_GET['bib'])) {
    die("<div class='text-danger text-center mt-5'>Parameter tidak lengkap!</div>");
}

$id_event_peserta = mysqli_real_escape_string($Conn, htmlspecialchars($_GET['id']));
$bib = mysqli_real_escape_string($Conn, htmlspecialchars($_GET['bib']));

// Validasi id_event_peserta dan bib di database
$CheckPeserta = mysqli_query($Conn, "SELECT * FROM event_peserta WHERE id_event_peserta='$id_event_peserta'");
if (mysqli_num_rows($CheckPeserta) === 0) {
    die("<div class='text-danger text-center mt-5'>Peserta tidak ditemukan!</div>");
}

$CheckBib = mysqli_query($Conn, "SELECT * FROM event_bib WHERE bib='$bib' AND id_event_peserta='$id_event_peserta'");
if (mysqli_num_rows($CheckBib) === 0) {
    die("<div class='text-danger text-center mt-5'>BIB tidak sesuai dengan peserta!</div>");
}

// Ambil data lengkap
$DataPeserta = mysqli_fetch_assoc($CheckPeserta);
$id_event_kategori = $DataPeserta['id_event_kategori'];
$nama_peserta = htmlspecialchars($DataPeserta['nama']);

// Ambil data kategori dan event
$QryKategori = mysqli_query($Conn, "SELECT * FROM event_kategori WHERE id_event_kategori='$id_event_kategori'");
$Kategori = mysqli_fetch_assoc($QryKategori);
$nama_kategori = htmlspecialchars($Kategori['kategori']);
$id_event = $Kategori['id_event'];

$QryEvent = mysqli_query($Conn, "SELECT * FROM event WHERE id_event='$id_event'");
$Event = mysqli_fetch_assoc($QryEvent);
$nama_event = htmlspecialchars($Event['nama_event']);

// Siapkan data untuk QR code
$qr_content = $id_event_peserta;

// Hasilkan QR langsung ke buffer (tanpa file sementara)
ob_start();
QRcode::png($qr_content, null, QR_ECLEVEL_L, 5, 2);
$imageString = base64_encode(ob_get_contents());
ob_end_clean();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>QR Code Peserta - <?= $nama_event ?></title>
    <!-- ✅ Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- ✅ Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- ✅ Animate.css -->
    <link href="https://cdn.jsdelivr.net/npm/animate.css@4.1.1/animate.min.css" rel="stylesheet">
    <!-- ✅ AOS (Animate On Scroll) -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #005bea, #00c6fb);
            font-family: 'Poppins', sans-serif;
            color: #333;
            overflow-x: hidden;
        }
        .qr-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 40px 20px;
        }
        .qr-card {
            background: #ffffffee;
            border-radius: 20px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
            padding: 40px 50px;
            text-align: center;
            max-width: 480px;
            position: relative;
            overflow: hidden;
            border: 3px solid #007bff20;
            transition: all 0.3s ease;
        }
        .qr-card:hover {
            transform: scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.25);
        }
        .qr-card::before {
            content: "";
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle at center, rgba(0,123,255,0.1), transparent 60%);
            transform: rotate(25deg);
        }
        .event-title {
            font-size: 22px;
            font-weight: 700;
            color: #0d6efd;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .category {
            font-size: 16px;
            color: #444;
            margin-top: 5px;
            font-weight: 500;
        }
        .participant {
            font-size: 22px;
            font-weight: 700;
            color: #222;
            margin: 20px 0 10px;
        }
        .bib-number {
            font-size: 56px;
            font-weight: 800;
            color: #dc3545;
            letter-spacing: 3px;
            margin-bottom: 20px;
        }
        .qr-frame {
            display: inline-block;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 16px;
            border: 3px solid #007bff40;
            box-shadow: inset 0 0 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .qr-frame:hover {
            border-color: #0d6efd;
            transform: scale(1.05);
        }
        .qr img {
            width: 200px;
            height: 200px;
        }
        .footer-note {
            margin-top: 25px;
            font-size: 13px;
            color: #777;
        }
        @media (max-width: 576px) {
            .qr-card {
                padding: 25px;
            }
            .bib-number {
                font-size: 42px;
            }
            .qr img {
                width: 160px;
                height: 160px;
            }
        }
    </style>
</head>
<body>

<div class="qr-wrapper">
    <div class="qr-card animate__animated animate__fadeInUp" data-aos="zoom-in">
        <div class="event-title"><?= $nama_event ?></div>
        <div class="category"><?= $nama_kategori ?></div>
        <div class="participant"><?= strtoupper($nama_peserta) ?></div>
        <div class="bib-number"><?= htmlspecialchars($bib) ?></div>
        <div class="qr-frame qr">
            <img src="data:image/png;base64,<?= $imageString ?>" alt="QR Code Peserta">
        </div>
        <div class="footer-note">Tunjukkan QR ini saat check-in lomba</div>
    </div>
</div>

<!-- ✅ JS Library -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
    AOS.init({ duration: 800 });
</script>

</body>
</html>
