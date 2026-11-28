<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');

    $response = ['success' => false, 'message' => ''];
    $errors = []; // Inisialisasi pesan error

    // Harus Login Terlebih Dulu
    if (empty($SessionIdAkses)) {
        $errors[] = 'Sesi akses sudah berakhir, silahkan login ulang!.';
    }

    // Pengaturan json sertifikat
    $file_path_setting = __DIR__ . '/setting_sertifikat.json';
    if (!file_exists($file_path_setting)) {
        $errors[] = 'File pengaturan sertifikat event tidak ditemukan pada directory yang seharusnya.';
    }

    // Validasi data input
    if (empty($_POST['tanggal_mulai'])) { $errors[] = 'Tanggal mulai harus diisi.'; }
    if (empty($_POST['tanggal_selesai'])) { $errors[] = 'Tanggal selesai harus diisi.'; }
    if (empty($_POST['tanggal_mulai_pendaftaran'])) { $errors[] = 'Tanggal mulai pendaftaran harus diisi.'; }
    if (empty($_POST['tanggal_selesai_pendaftaran'])) { $errors[] = 'Tanggal selesai pendaftaran harus diisi.'; }
    if (empty($_POST['nama_event'])) { $errors[] = 'Nama event harus diisi.'; }
    if (isset($_POST['nama_event']) && strlen($_POST['nama_event']) > 100) { $errors[] = 'Nama event tidak boleh lebih dari 100 karakter.'; }
    if (empty($_POST['keterangan'])) { $errors[] = 'Keterangan harus diisi.'; }
    if (isset($_POST['keterangan']) && strlen($_POST['keterangan']) > 1500) { $errors[] = 'Keterangan tidak boleh lebih dari 1500 karakter.'; }
    if (empty($_FILES['poster']['name'])) { $errors[] = 'Poster harus diunggah.'; }

    // Jika ada error, kirim respons dengan daftar pesan error
    if (!empty($errors)) {
        $response['message'] = implode('<br>', $errors);
        echo json_encode($response);
        exit;
    }

    // Validasi tanggal
    $jam_mulai = $_POST['jam_mulai'] ?? '00:00:00';
    $jam_selesai = $_POST['jam_selesai'] ?? '23:59:59';
    $jam_mulai_pendaftaran = $_POST['jam_mulai_pendaftaran'] ?? '00:00:00';
    $jam_selesai_pendaftaran = $_POST['jam_selesai_pendaftaran'] ?? '23:59:59';

    $tanggal_mulai = $_POST['tanggal_mulai'] . ' ' . $jam_mulai;
    $tanggal_selesai = $_POST['tanggal_selesai'] . ' ' . $jam_selesai;
    $tanggal_mulai_pendaftaran = $_POST['tanggal_mulai_pendaftaran'] . ' ' . $jam_mulai_pendaftaran;
    $tanggal_selesai_pendaftaran = $_POST['tanggal_selesai_pendaftaran'] . ' ' . $jam_selesai_pendaftaran;

    if (strtotime($tanggal_mulai) > strtotime($tanggal_selesai)) {
        $response['message'] = 'Tanggal mulai tidak boleh melebihi tanggal selesai.';
        echo json_encode($response);
        exit;
    }
    if (strtotime($tanggal_mulai_pendaftaran) > strtotime($tanggal_selesai_pendaftaran)) {
        $response['message'] = 'Tanggal mulai pendaftaran tidak boleh melebihi tanggal selesai pendaftaran.';
        echo json_encode($response);
        exit;
    }
    if (strtotime($tanggal_mulai_pendaftaran) > strtotime($tanggal_mulai)) {
        $response['message'] = 'Tanggal mulai pendaftaran tidak boleh melebihi tanggal mulai event.';
        echo json_encode($response);
        exit;
    }
    if (strtotime($tanggal_selesai_pendaftaran) > strtotime($tanggal_mulai)) {
        $response['message'] = 'Tanggal selesai pendaftaran tidak boleh melebihi tanggal mulai event.';
        echo json_encode($response);
        exit;
    }

    // Validasi file poster
    if ($_FILES['poster']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah file poster (Kode error: ' . $_FILES['poster']['error'] . ').';
    } else {
        $poster_ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
        $allowed_poster_types = ['png', 'jpg', 'jpeg', 'gif'];
        if (!in_array($poster_ext, $allowed_poster_types, true)) {
            $errors[] = 'Format file poster harus PNG, JPG, JPEG, atau GIF.';
        }
        if ($_FILES['poster']['size'] > 5 * 1024 * 1024) { // 5 MB
            $errors[] = 'Ukuran file poster tidak boleh lebih dari 5 MB.';
        }
    }

    // Jika ada error pada validasi file, kirim respons dengan daftar pesan error
    if (!empty($errors)) {
        $response['message'] = implode('<br>', $errors);
        echo json_encode($response);
        exit;
    }

    // Generate id_event yang aman (diawali huruf agar MySQL tidak membacanya sebagai angka / notasi ilmiah)
    $id_event = 'EVT' . date('YmdHis') . bin2hex(random_bytes(7));

    // Upload poster
    $poster_dir = __DIR__ . '/../../assets/img/Poster/';
    if (!is_dir($poster_dir)) {
        mkdir($poster_dir, 0755, true);
    }
    $poster_name = bin2hex(random_bytes(16)) . '.' . $poster_ext;
    $poster_upload_path = $poster_dir . $poster_name;
    if (!move_uploaded_file($_FILES['poster']['tmp_name'], $poster_upload_path)) {
        $response['message'] = 'Gagal mengunggah poster, coba lagi.';
        echo json_encode($response);
        exit;
    }

    // Lengkapi Variabel
    $nama_event = validateAndSanitizeInput($_POST['nama_event']);
    $keterangan = $_POST['keterangan'];
    $tanggal_mulai = validateAndSanitizeInput($tanggal_mulai);
    $tanggal_selesai = validateAndSanitizeInput($tanggal_selesai);
    $tanggal_mulai_pendaftaran = validateAndSanitizeInput($tanggal_mulai_pendaftaran);
    $tanggal_selesai_pendaftaran = validateAndSanitizeInput($tanggal_selesai_pendaftaran);
    $rute_name = "";

    // Pengaturan sertifikat default
    $sertifikat = file_get_contents($file_path_setting);

    // Insert data ke database
    $query = "INSERT INTO event (id_event, tanggal_mulai, tanggal_selesai, mulai_pendaftaran, selesai_pendaftaran, 
            nama_event, keterangan, poster, rute, sertifikat) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $Conn->prepare($query);
    $stmt->bind_param(
        "ssssssssss",
        $id_event,
        $tanggal_mulai,
        $tanggal_selesai,
        $tanggal_mulai_pendaftaran,
        $tanggal_selesai_pendaftaran,
        $nama_event,
        $keterangan,
        $poster_name,
        $rute_name,
        $sertifikat
    );

    if ($stmt->execute()) {
        $stmt->close();
        $kategori_log = "Event";
        $deskripsi_log = "Input Event";
        $InputLog = addLog($Conn, $SessionIdAkses, $now, $kategori_log, $deskripsi_log);
        if ($InputLog == "Success") {
            $response['success'] = true;
        } else {
            $response['message'] = 'Terjadi kesalahan pada saat input log.';
        }
    } else {
        $stmt->close();
        if (file_exists($poster_upload_path)) {
            unlink($poster_upload_path);
        }
        $response['message'] = 'Gagal menyimpan data, coba lagi.';
    }
    echo json_encode($response);
?>
