<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');
    $now = date('Y-m-d H:i:s');

    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
        exit;
    }

    // Validasi input wajib
    if (empty($_POST['nama_akses'])) {
        echo '<small class="text-danger">Nama tidak boleh kosong</small>';
        exit;
    }
    if (empty($_POST['kontak_akses'])) {
        echo '<small class="text-danger">Kontak tidak boleh kosong</small>';
        exit;
    }

    $kontak_raw = (string)$_POST['kontak_akses'];
    $JumlahKarakterKontak = strlen($kontak_raw);
    if ($JumlahKarakterKontak > 20 || $JumlahKarakterKontak < 6 || !preg_match("/^[0-9]*$/", $kontak_raw)) {
        echo '<small class="text-danger">Kontak terdiri dari 6-20 karakter numerik</small>';
        exit;
    }

    if (empty($_POST['email_akses'])) {
        echo '<small class="text-danger">Email tidak boleh kosong</small>';
        exit;
    }
    if (empty($_POST['password1'])) {
        echo '<small class="text-danger">Password tidak boleh kosong</small>';
        exit;
    }
    if ($_POST['password1'] !== ($_POST['password2'] ?? '')) {
        echo '<small class="text-danger">Password Tidak sama</small>';
        exit;
    }

    $password_raw = (string)$_POST['password1'];
    $JumlahKarakterPassword = strlen($password_raw);
    if ($JumlahKarakterPassword > 20 || $JumlahKarakterPassword < 6 || !preg_match("/^[a-zA-Z0-9]*$/", $password_raw)) {
        echo '<small class="text-danger">Password hanya boleh terdiri dari 6-20 karakter huruf dan angka</small>';
        exit;
    }

    $akses_raw = !empty($_POST['akses']) ? $_POST['akses'] : ($_POST['grup_akses'] ?? '');
    if (empty($akses_raw)) {
        echo '<small class="text-danger">Level akses tidak boleh kosong</small>';
        exit;
    }

    // Sanitasi input
    $nama_akses = validateAndSanitizeInput($_POST['nama_akses']);
    $kontak_akses = validateAndSanitizeInput($kontak_raw);
    $email_akses = validateAndSanitizeInput($_POST['email_akses']);
    $akses = validateAndSanitizeInput($akses_raw);
    $password_hash = password_hash(validateAndSanitizeInput($password_raw), PASSWORD_DEFAULT);

    // Cek duplikasi kontak dan email dalam 1 query menggunakan Prepared Statement
    $stmtDup = $Conn->prepare("SELECT kontak_akses, email_akses FROM akses WHERE kontak_akses = ? OR email_akses = ? LIMIT 1");
    $stmtDup->bind_param("ss", $kontak_akses, $email_akses);
    $stmtDup->execute();
    $dupRow = $stmtDup->get_result()->fetch_assoc();
    $stmtDup->close();

    if (!empty($dupRow)) {
        if (($dupRow['kontak_akses'] ?? '') === $kontak_akses) {
            echo '<small class="text-danger">Nomor kontak tersebut sudah terdaftar</small>';
        } else {
            echo '<small class="text-danger">Email sudah digunakan</small>';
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
        $ukuran_gambar = (int)$_FILES['image_akses']['size'];
        if ($ukuran_gambar >= 2000000) {
            echo '<small class="text-danger">File gambar tidak boleh lebih dari 2 mb</small>';
            exit;
        }

        // Validasi MIME type aman (PHP 8.5 compatible)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $finfo->file($_FILES['image_akses']['tmp_name']);
        $allowedMimes = [
            'image/jpeg' => 'jpeg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
        ];
        if (!isset($allowedMimes[$mime_type])) {
            echo '<small class="text-danger">Tipe file hanya boleh JPG, JPEG, PNG dan GIF</small>';
            exit;
        }

        $uploadDir = __DIR__ . '/../../assets/img/User/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $namabaru = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime_type];
        $uploadPath = $uploadDir . $namabaru;

        if (!is_uploaded_file($_FILES['image_akses']['tmp_name']) || !move_uploaded_file($_FILES['image_akses']['tmp_name'], $uploadPath)) {
            echo '<small class="text-danger">Upload file gambar gagal</small>';
            exit;
        }
    }

    // Simpan data akses menggunakan Prepared Statement
    $stmtInsert = $Conn->prepare(
        "INSERT INTO akses (nama_akses, kontak_akses, email_akses, password, image_akses, akses, datetime_daftar, datetime_update)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmtInsert->bind_param("ssssssss", $nama_akses, $kontak_akses, $email_akses, $password_hash, $namabaru, $akses, $now, $now);
    $insertOk = $stmtInsert->execute();
    $id_akses = $Conn->insert_id;
    $stmtInsert->close();

    if (!$insertOk) {
        if (!empty($uploadPath) && file_exists($uploadPath)) {
            unlink($uploadPath);
        }
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data akses</small>';
        exit;
    }

    // Ambil uuid_akses_entitas berdasarkan nama akses
    $stmtEntitas = $Conn->prepare("SELECT uuid_akses_entitas FROM akses_entitas WHERE akses = ? LIMIT 1");
    $stmtEntitas->bind_param("s", $akses);
    $stmtEntitas->execute();
    $entitasRow = $stmtEntitas->get_result()->fetch_assoc();
    $stmtEntitas->close();

    $uuid_akses_entitas = $entitasRow['uuid_akses_entitas'] ?? '';
    if (!empty($uuid_akses_entitas)) {
        // Salin semua izin dari akses_referensi + akses_fitur dalam 1 query INSERT-SELECT
        $stmtIzin = $Conn->prepare(
            "INSERT INTO akses_ijin (id_akses, id_akses_fitur, kode, nama, kategori)
             SELECT ?, ar.id_akses_fitur, af.kode, af.nama, af.kategori
             FROM akses_referensi ar
             INNER JOIN akses_fitur af ON ar.id_akses_fitur = af.id_akses_fitur
             WHERE ar.uuid_akses_entitas = ? AND af.kode IS NOT NULL AND af.kode != ''"
        );
        $stmtIzin->bind_param("is", $id_akses, $uuid_akses_entitas);
        $izinOk = $stmtIzin->execute();
        $stmtIzin->close();

        if (!$izinOk) {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data ijin akses</small>';
            exit;
        }
    }

    // Simpan log aktivitas
    $InputLog = addLog($Conn, $SessionIdAkses, $now, "Akses", "Input Akses");
    if ($InputLog === "Success") {
        echo '<small class="text-success" id="NotifikasiTambahAksesBerhasil">Success</small>';
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan log aktivitas</small>';
    }
?>
