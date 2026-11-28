<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    // Zona Waktu
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');

    // Harus Login Terlebih Dulu
    if (empty($SessionIdAkses)) {
        echo '
            <div class="alert alert-danger">
                <small>Sesi akses sudah berakhir, silahkan login ulang!</small>
            </div>
        ';
        exit;
    }

    // Validasi id_event, kategori, dan batas_limit tidak boleh kosong
    if (empty($_POST['id_event'])) {
        echo '
            <div class="alert alert-danger">
                <small>ID Event Tidak Boleh Kosong!</small>
            </div>
        ';
        exit;
    }
    if (empty($_POST['kategori'])) {
        echo '
            <div class="alert alert-danger">
                <small>Nama Kategori Tidak Boleh Kosong!</small>
            </div>
        ';
        exit;
    }
    if (empty($_POST['batas_limit'])) {
        echo '
            <div class="alert alert-danger">
                <small>Batas Limit Jumlah Pendaftar Tidak Boleh Kosong!</small>
            </div>
        ';
        exit;
    }

    // Buat variabel
    $id_event = validateAndSanitizeInput($_POST['id_event']);
    $kategori = validateAndSanitizeInput($_POST['kategori']);
    $batas_limit = validateAndSanitizeInput($_POST['batas_limit']);
    $biaya_pendaftaran_raw = (string)($_POST['biaya_pendaftaran'] ?? '0');
    $deskripsi_raw = (string)($_POST['deskripsi'] ?? '');
    $biaya_pendaftaran = validateAndSanitizeInput($biaya_pendaftaran_raw);
    $deskripsi = validateAndSanitizeInput($deskripsi_raw);

    // Validasi Jumlah Karakter
    if (strlen($_POST['kategori']) > 50) {
        echo '
            <div class="alert alert-danger">
                <small>Kategori tidak boleh lebih dari 50 karakter</small>
            </div>
        ';
        exit;
    }
    if (strlen($biaya_pendaftaran_raw) > 10) {
        echo '
            <div class="alert alert-danger">
                <small>Biaya pendaftaran tidak boleh lebih dari 10 karakter</small>
            </div>
        ';
        exit;
    }
    if (strlen($deskripsi_raw) > 500) {
        echo '
            <div class="alert alert-danger">
                <small>Deskripsi tidak boleh lebih dari 500 karakter</small>
            </div>
        ';
        exit;
    }

    // Validasi tipe angka
    if (!ctype_digit($biaya_pendaftaran_raw)) {
        echo '
            <div class="alert alert-danger">
                <small>Biaya pendaftaran hanya boleh diisi dengan angka!</small>
            </div>
        ';
        exit;
    }
    if (!ctype_digit((string)$_POST['batas_limit'])) {
        echo '
            <div class="alert alert-danger">
                <small>Batas limit hanya boleh diisi dengan angka!</small>
            </div>
        ';
        exit;
    }
    $batas_limit_int = (int)$batas_limit;

    // Validasi File Rute jika ada
    $validasi_rute = "Valid";
    $rute_name = "";
    $rute_upload_path = "";

    if (isset($_FILES['rute']) && $_FILES['rute']['error'] !== UPLOAD_ERR_NO_FILE) {
        $fileError = $_FILES['rute']['error'];
        if ($fileError !== UPLOAD_ERR_OK) {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE   => 'Ukuran file rute melebihi batas maksimal server (' . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_FORM_SIZE  => 'Ukuran file rute melebihi batas maksimal form.',
                UPLOAD_ERR_PARTIAL    => 'File rute hanya terunggah sebagian, silakan coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary server tidak ditemukan.',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file rute ke disk server.',
                UPLOAD_ERR_EXTENSION  => 'Upload file rute dihentikan oleh ekstensi PHP.',
            ];
            $validasi_rute = $uploadErrors[$fileError] ?? 'Terjadi kesalahan saat mengunggah file rute (Kode: ' . $fileError . ').';
        } else {
            $rute_ext = strtolower(pathinfo($_FILES['rute']['name'], PATHINFO_EXTENSION));
            if ($rute_ext !== 'gpx') {
                $validasi_rute = 'Format file rute harus GPX.';
            } elseif ($_FILES['rute']['size'] > 5 * 1024 * 1024) { // 5 MB
                $validasi_rute = 'Ukuran file rute tidak boleh lebih dari 5 MB.';
            } else {
                $rute_dir = __DIR__ . '/../../assets/img/Rute/';
                if (!is_dir($rute_dir)) {
                    mkdir($rute_dir, 0755, true);
                }

                $rute_name = bin2hex(random_bytes(16)) . '.' . $rute_ext;
                $rute_upload_path = $rute_dir . $rute_name;

                error_clear_last();
                if (!is_uploaded_file($_FILES['rute']['tmp_name'])) {
                    $validasi_rute = 'File rute tidak valid (bukan file upload yang sah, kode error: ' . $fileError . ').';
                    $rute_name = "";
                    $rute_upload_path = "";
                } elseif (!@move_uploaded_file($_FILES['rute']['tmp_name'], $rute_upload_path)) {
                    $lastError = error_get_last();
                    $serverMsg = $lastError['message'] ?? 'Tidak ada detail error dari server';
                    $writableStatus = is_writable($rute_dir) ? 'writable' : 'not writable';
                    $validasi_rute = 'Gagal mengunggah file rute. Response server: ' . $serverMsg . ' (Folder: ' . $writableStatus . ')';
                    $rute_name = "";
                    $rute_upload_path = "";
                } else {
                    // Validasi isi file GPX (XML)
                    libxml_use_internal_errors(true);
                    $xml = simplexml_load_file($rute_upload_path);
                    if ($xml === false) {
                        $xmlErrors = array_map(static fn($e) => trim($e->message), libxml_get_errors());
                        libxml_clear_errors();
                        if (file_exists($rute_upload_path)) {
                            unlink($rute_upload_path);
                        }
                        $validasi_rute = 'File rute GPX tidak valid. Response server: ' . (!empty($xmlErrors) ? implode('; ', $xmlErrors) : 'Format XML tidak dapat dibaca.');
                        $rute_name = "";
                        $rute_upload_path = "";
                    }
                    libxml_use_internal_errors(false);
                }
            }
        }
    }

    if ($validasi_rute !== "Valid") {
        echo '
            <div class="alert alert-danger">
                <small>' . htmlspecialchars($validasi_rute, ENT_QUOTES, 'UTF-8') . '</small>
            </div>
        ';
        exit;
    }

    // Insert data ke database
    $query = "INSERT INTO event_kategori (id_event, kategori, biaya_pendaftaran, deskripsi, batas_limit, rute) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $Conn->prepare($query);
    $stmt->bind_param("ssssis", $id_event, $kategori, $biaya_pendaftaran, $deskripsi, $batas_limit_int, $rute_name);

    if ($stmt->execute()) {
        $stmt->close();
        $kategori_log = "Event";
        $deskripsi_log = "Input Kategori Event";
        $InputLog = addLog($Conn, $SessionIdAkses, $now, $kategori_log, $deskripsi_log);
        if ($InputLog == "Success") {
            echo '<code id="NotifikasiTambahKategoriBerhasil">Success</code>';
        } else {
            echo '<code id="NotifikasiTambahKategoriBerhasil">Terjadi kesalahan pada saat menyimpan log</code>';
        }
    } else {
        $stmt->close();
        // Hapus file rute yang sudah terunggah jika insert ke database gagal
        if (!empty($rute_upload_path) && file_exists($rute_upload_path)) {
            unlink($rute_upload_path);
        }
        echo '<code id="NotifikasiTambahKategoriBerhasil">Terjadi kesalahan pada saat menyimpan data</code>';
    }
?>
