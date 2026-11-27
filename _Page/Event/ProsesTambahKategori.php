<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    //zona Waktu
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

    //Validasi id_event dan kategori tidak boleh kosong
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

    //Buat variabel
    $id_event=validateAndSanitizeInput($_POST['id_event']);
    $kategori=validateAndSanitizeInput($_POST['kategori']);
    $batas_limit=validateAndSanitizeInput($_POST['batas_limit']);
    $biaya_pendaftaran=$_POST['biaya_pendaftaran'] ?? 0;
    $deskripsi=$_POST['deskripsi'] ?? "";
    $biaya_pendaftaran = validateAndSanitizeInput($biaya_pendaftaran);
    $deskripsi = validateAndSanitizeInput($deskripsi);

    //Validasi Jumlah Karakter
    if (strlen($_POST['kategori']) > 50) { 
        echo '
            <div class="alert alert-danger">
                <small>Kategori tidak boleh lebih dari 50 karakter</small>
            </div>
        ';
        exit;
    }
    if (strlen($_POST['biaya_pendaftaran']) > 10) { 
        echo '
            <div class="alert alert-danger">
                <small>Biaya pendaftaran tidak boleh lebih dari 10 karakter</small>
            </div>
        ';
        exit;
    }
    if (strlen($_POST['deskripsi']) > 500) { 
        echo '
            <div class="alert alert-danger">
                <small>Deskripsi tidak boleh lebih dari 500 karakter</small>
            </div>
        ';
        exit;
    }

    //Validasi tipe angka
    if (!ctype_digit($_POST['biaya_pendaftaran'])) {
        echo '
            <div class="alert alert-danger">
                <small>Biaya pendaftaran hanya boleh diisi dengan angka!</small>
            </div>
        ';
        exit;
    }

    //Validasi File Rute jika ada
    $validasi_rute="Valid";
    $rute_name="";
    if(!empty($_FILES['rute']['name'])){
        $rute_ext = strtolower(pathinfo($_FILES['rute']['name'], PATHINFO_EXTENSION));
        if ($rute_ext !== 'gpx') {
            $validasi_rute= 'Format file rute harus GPX.';
        }else{
            if ($_FILES['rute']['size'] > 5 * 1024 * 1024) { // 5 MB
                $validasi_rute = 'Ukuran file rute tidak boleh lebih dari 5 MB.';
            }else{
                $rute_name = bin2hex(random_bytes(16)) . '.' . $rute_ext;
                $rute_upload_path = '../../assets/img/Rute/' . $rute_name;
                if (!move_uploaded_file($_FILES['rute']['tmp_name'], $rute_upload_path)) {
                    $validasi_rute = 'Gagal mengunggah file rute, coba lagi.';
                }else{
                    $validasi_rute="Valid";
                }
            }
        }
    }
    if($validasi_rute!=="Valid"){
        echo '
            <div class="alert alert-danger">
                <small>'.$validasi_rute.'</small>
            </div>
        ';
        exit;
    }

    // Insert data ke database
    $query = "INSERT INTO event_kategori (id_event, kategori, biaya_pendaftaran, deskripsi, batas_limit, rute) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $Conn->prepare($query);
    $stmt->bind_param("ssssis", $id_event, $kategori, $biaya_pendaftaran, $deskripsi, $batas_limit, $rute_name);
    if ($stmt->execute()) {
        $kategori_log = "Event";
        $deskripsi_log = "Input Kategori Event";
        $InputLog = addLog($Conn, $SessionIdAkses, $now, $kategori_log, $deskripsi_log);
        if ($InputLog == "Success") {
            echo '<code id="NotifikasiTambahKategoriBerhasil">Success</code>';
        } else {
            echo '<code id="NotifikasiTambahKategoriBerhasil">Terjadi kesalahan pada saat menyimpan log</code>';
        }
    } else {
        echo '<code id="NotifikasiTambahKategoriBerhasil">Terjadi kesalahan pada saat menyimpan data</code>';
    }
?>
