<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    //Zona waktu
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');

    //Validasi Akses
    if (empty($SessionIdAkses)) {
        echo '<div class="alert alert-danger">Sesi Akses Sudah Berakhir! Silahkan Login Ulang!</div>';
        exit;
    }

    //Validasi id_event tidak boleh kosong
    if(empty($_POST['id_event'])){
        echo '<div class="alert alert-danger">ID Event Tidak Boleh Kosong</div>';
        exit;
    }

    if (empty($_FILES['poster_event']['name'])) {
        echo '<div class="alert alert-danger">Tidak ada file poster yang dipilih</div>';
        exit;
    }

    //Buat variabel
    $id_event=validateAndSanitizeInput($_POST['id_event']);

    //Validasi File
    $poster_ext = strtolower(pathinfo($_FILES['poster_event']['name'], PATHINFO_EXTENSION));
    $allowed_poster_types = ['png', 'jpg', 'jpeg', 'gif'];
    if (!in_array($poster_ext, $allowed_poster_types)) {
        echo '<div class="alert alert-danger">Format file poster harus PNG, JPG, JPEG, atau GIF.</div>';
        exit;
    }

    if ($_FILES['poster_event']['size'] > 5 * 1024 * 1024) { // 5 MB
        echo '<div class="alert alert-danger">Ukuran file poster tidak boleh lebih dari 5 MB.</div>';
        exit;
    }

    //Buat nama file
    $poster_name = bin2hex(random_bytes(16)) . '.' . $poster_ext;
    $poster_upload_path = '../../assets/img/Poster/' . $poster_name;
    if (!move_uploaded_file($_FILES['poster_event']['tmp_name'], $poster_upload_path)) {
        echo '<div class="alert alert-danger">Gagal upload file poster! Silahkan Coba lagi</div>';
        exit;
    }

    //Tambahkan file
    // Insert data ke database dengan prepared statment
    $query = "INSERT INTO event_poster (id_event, poster_event) VALUES (?, ?)";
    $stmt = $Conn->prepare($query);
    $stmt->bind_param("ss", $id_event, $poster_name);

    if ($stmt->execute()) {
        $kategori_log = "Event";
        $deskripsi_log = "Tambah Poster Event";
        $InputLog = addLog($Conn, $SessionIdAkses, $now, $kategori_log, $deskripsi_log);
        if ($InputLog == "Success") {
            echo '<div class="alert alert-success" id="NotifikasiTambahPosterBerhasil">Success</div>';
        } else {
            echo '<div class="alert alert-danger">Terjadi kesalahan pada saat input log.</div>';
            exit;
        }
    } else {
        echo '<div class="alert alert-danger">Gagal menyimpan data, coba lagi.</div>';
        exit;
    }
?>