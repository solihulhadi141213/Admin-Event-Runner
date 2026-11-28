<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');

    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
        exit;
    }
    if (empty($_POST['id_akses'])) {
        echo '<small class="text-danger">ID Akses Tidak Boleh Kosong</small>';
        exit;
    }
    if (empty($_POST['nama_akses'])) {
        echo '<small class="text-danger">Nama Tidak Boleh Kosong</small>';
        exit;
    }
    if (empty($_POST['kontak_akses'])) {
        echo '<small class="text-danger">Nomor Kontak Tidak Boleh Kosong</small>';
        exit;
    }

    $kontak_raw = (string)$_POST['kontak_akses'];
    $JumlahKarakterKontak = strlen($kontak_raw);
    if ($JumlahKarakterKontak > 20 || $JumlahKarakterKontak < 6 || !preg_match("/^[0-9]*$/", $kontak_raw)) {
        echo '<small class="text-danger">Kontak hanya boleh 6-20 karakter</small>';
        exit;
    }
    if (empty($_POST['email_akses'])) {
        echo '<small class="text-danger">Email Tidak Boleh Kosong</small>';
        exit;
    }

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);
    $nama_akses = validateAndSanitizeInput($_POST['nama_akses']);
    $kontak_akses = validateAndSanitizeInput($kontak_raw);
    $email_akses = validateAndSanitizeInput($_POST['email_akses']);

    // Cek duplikasi kontak atau email pada user lain dalam 1 query
    $stmtDup = $Conn->prepare(
        "SELECT kontak_akses, email_akses
         FROM akses
         WHERE (kontak_akses = ? OR email_akses = ?) AND id_akses != ?
         LIMIT 1"
    );
    $stmtDup->bind_param("sss", $kontak_akses, $email_akses, $id_akses);
    $stmtDup->execute();
    $dupRow = $stmtDup->get_result()->fetch_assoc();
    $stmtDup->close();

    if (!empty($dupRow)) {
        if (($dupRow['kontak_akses'] ?? '') === $kontak_akses) {
            echo '<small class="text-danger">Nomor kontak sudah terdaftar</small>';
        } else {
            echo '<small class="text-danger">Email Sudah Terdaftar</small>';
        }
        exit;
    }

    // Validasi & upload gambar jika ada
    $namabaru = "";
    $uploadPath = "";
    if (isset($_FILES['image_akses']) && $_FILES['image_akses']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image_akses']['error'] !== UPLOAD_ERR_OK) {
            echo '<small class="text-danger">Gagal mengunggah file gambar (Kode error: ' . (int)$_FILES['image_akses']['error'] . ')</small>';
            exit;
        }
        if ((int)$_FILES['image_akses']['size'] >= 2000000) {
            echo '<small class="text-danger">File tidak boleh lebih dari 2 Mb</small>';
            exit;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $finfo->file($_FILES['image_akses']['tmp_name']);
        $allowedMimes = [
            'image/jpeg' => 'jpeg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
        ];
        if (!isset($allowedMimes[$mime_type])) {
            echo '<small class="text-danger">Format File Hanya Boleh JPG, JPEG, PNG and GIF</small>';
            exit;
        }

        $uploadDir = __DIR__ . '/../../assets/img/User/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $namabaru = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime_type];
        $uploadPath = $uploadDir . $namabaru;

        if (!is_uploaded_file($_FILES['image_akses']['tmp_name']) || !move_uploaded_file($_FILES['image_akses']['tmp_name'], $uploadPath)) {
            echo '<small class="text-danger">Upload File Gagal</small>';
            exit;
        }
    }

    // Update data akses menggunakan Prepared Statement
    if ($namabaru !== "") {
        $stmtUpdate = $Conn->prepare(
            "UPDATE akses SET nama_akses = ?, kontak_akses = ?, email_akses = ?, image_akses = ?, datetime_update = ? WHERE id_akses = ?"
        );
        $stmtUpdate->bind_param("ssssss", $nama_akses, $kontak_akses, $email_akses, $namabaru, $now, $id_akses);
    } else {
        $stmtUpdate = $Conn->prepare(
            "UPDATE akses SET nama_akses = ?, kontak_akses = ?, email_akses = ?, datetime_update = ? WHERE id_akses = ?"
        );
        $stmtUpdate->bind_param("sssss", $nama_akses, $kontak_akses, $email_akses, $now, $id_akses);
    }

    $updateOk = $stmtUpdate->execute();
    $stmtUpdate->close();

    if ($updateOk) {
        $_SESSION["NotifikasiSwal"] = "Edit Akses Berhasil";
        echo '<small class="text-success" id="NotifikasiEditAksesBerhasil">Success</small>';
    } else {
        if (!empty($uploadPath) && file_exists($uploadPath)) {
            unlink($uploadPath);
        }
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data akses</small>';
    }
?>
