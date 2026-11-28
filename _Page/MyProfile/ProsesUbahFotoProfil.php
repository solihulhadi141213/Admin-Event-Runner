<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');
    $now = date('Y-m-d H:i:s');

    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang Terlebih Dulu</small>';
        exit;
    }

    if (!isset($_FILES['foto_saya']) || $_FILES['foto_saya']['error'] === UPLOAD_ERR_NO_FILE) {
        echo '<small class="text-danger">File tidak boleh kosong</small>';
        exit;
    }
    if ($_FILES['foto_saya']['error'] !== UPLOAD_ERR_OK) {
        echo '<small class="text-danger">Gagal mengunggah file gambar (Kode error: ' . (int)$_FILES['foto_saya']['error'] . ')</small>';
        exit;
    }

    $id_akses = $SessionIdAkses;

    // Ambil nama file foto lama menggunakan Prepared Statement
    $stmtInfo = $Conn->prepare("SELECT image_akses FROM akses WHERE id_akses = ? LIMIT 1");
    $stmtInfo->bind_param("s", $id_akses);
    $stmtInfo->execute();
    $infoRow = $stmtInfo->get_result()->fetch_assoc();
    $stmtInfo->close();
    $image_akses_lama = $infoRow['image_akses'] ?? '';

    if ((int)$_FILES['foto_saya']['size'] >= 2000000) {
        echo '<small class="text-danger">File gambar tidak boleh lebih dari 2 Mb</small>';
        exit;
    }

    // Validasi MIME type aman (PHP 8.5 compatible)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($_FILES['foto_saya']['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpeg',
        'image/jpg'  => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowedMimes[$mime_type])) {
        echo '<small class="text-danger">Tipe file hanya boleh JPG, JPEG, PNG and GIF</small>';
        exit;
    }

    $uploadDir = __DIR__ . '/../../assets/img/User/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $namabaru = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime_type];
    $path = $uploadDir . $namabaru;

    if (!is_uploaded_file($_FILES['foto_saya']['tmp_name']) || !move_uploaded_file($_FILES['foto_saya']['tmp_name'], $path)) {
        echo '<small class="text-danger">Upload gambar gagal</small>';
        exit;
    }

    // Update foto di database menggunakan Prepared Statement
    $stmtUpdate = $Conn->prepare("UPDATE akses SET image_akses = ?, datetime_update = ? WHERE id_akses = ?");
    $stmtUpdate->bind_param("sss", $namabaru, $now, $id_akses);
    $updateOk = $stmtUpdate->execute();
    $stmtUpdate->close();

    if ($updateOk) {
        if (!empty($image_akses_lama)) {
            $UrlFileLama = $uploadDir . basename($image_akses_lama);
            if (is_file($UrlFileLama)) {
                unlink($UrlFileLama);
            }
        }
        $_SESSION["NotifikasiSwal"] = "Ubah Foto Berhasil";
        echo '<small class="text-success" id="NotifikasiUbahFotoProfilBerhasil">Success</small>';
    } else {
        if (file_exists($path)) {
            unlink($path);
        }
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data</small>';
    }
?>
