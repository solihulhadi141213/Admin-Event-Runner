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

    if (empty($_POST['id_akses'])) {
        echo '<small class="text-danger">ID Akses tidak boleh kosong</small>';
        exit;
    }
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
        echo '<small class="text-danger">Kontak hanya boleh terdiri dari 6-20 karakter numerik</small>';
        exit;
    }

    if (empty($_POST['email_akses'])) {
        echo '<small class="text-danger">Email tidak boleh kosong</small>';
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
            echo '<small class="text-danger">Email yang anda gunakan sudah terdaftar</small>';
        }
        exit;
    }

    // Update data akses menggunakan Prepared Statement
    $stmtUpdate = $Conn->prepare(
        "UPDATE akses SET nama_akses = ?, kontak_akses = ?, email_akses = ?, datetime_update = ? WHERE id_akses = ?"
    );
    $stmtUpdate->bind_param("sssss", $nama_akses, $kontak_akses, $email_akses, $now, $id_akses);
    $updateOk = $stmtUpdate->execute();
    $stmtUpdate->close();

    if ($updateOk) {
        $InputLog = addLog($Conn, $SessionIdAkses, $now, "Akses", "Edit Akses");
        if ($InputLog === "Success") {
            echo '<small class="text-success" id="NotifikasiEditAksesBerhasil">Success</small>';
        } else {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan log aktivitas</small>';
        }
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data</small>';
    }
?>
