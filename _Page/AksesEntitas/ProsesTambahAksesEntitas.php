<?php
    date_default_timezone_set("Asia/Jakarta");
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    $now = date('Y-m-d H:i:s');

    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi akses sudah berakhir, silahkan login ulang!</small>';
        exit;
    }

    $aksesRaw = trim((string) ($_POST['akses'] ?? ''));
    $keteranganRaw = trim((string) ($_POST['keterangan'] ?? ''));
    $rulesRaw = $_POST['rules'] ?? [];

    if ($aksesRaw === '') {
        echo '<small class="text-danger">Nama Entitas Akses Tidak Boleh Kosong</small>';
        exit;
    }
    if ($keteranganRaw === '') {
        echo '<small class="text-danger">Setidaknya anda harus menulis keterangan mengenai entitas yang anda buat</small>';
        exit;
    }
    if (!is_array($rulesRaw) || count($rulesRaw) === 0) {
        echo '<small class="text-danger">Fitur Entitas Tidak Boleh Kosong</small>';
        exit;
    }
    if (mb_strlen($aksesRaw) > 20) {
        echo '<small class="text-danger">Nama Entitas Akses Tidak Boleh Lebih Dari 20 Karakter</small>';
        exit;
    }
    if (mb_strlen($keteranganRaw) > 200) {
        echo '<small class="text-danger">Keterangan Tidak Boleh Lebih Dari 200 Karakter</small>';
        exit;
    }

    $akses = validateAndSanitizeInput($aksesRaw);
    $keterangan = validateAndSanitizeInput($keteranganRaw);
    $standarFitur = array_values(array_unique(array_filter(array_map('intval', $rulesRaw), fn($id) => $id > 0)));

    if (count($standarFitur) === 0) {
        echo '<small class="text-danger">Ijin Akses Entitas Tidak Boleh Kosong</small>';
        exit;
    }

    // Cek duplikat nama entitas
    $stmtCek = $Conn->prepare("SELECT uuid_akses_entitas FROM akses_entitas WHERE akses = ? LIMIT 1");
    $stmtCek->bind_param("s", $akses);
    $stmtCek->execute();
    $exists = $stmtCek->get_result()->num_rows > 0;
    $stmtCek->close();

    if ($exists) {
        echo '<small class="text-danger">Data Yang Anda Input Sudah Ada</small>';
        exit;
    }

    $uuid = GenerateToken(32);

    $Conn->begin_transaction();
    try {
        $stmtInsert = $Conn->prepare("INSERT INTO akses_entitas (uuid_akses_entitas, akses, keterangan) VALUES (?, ?, ?)");
        $stmtInsert->bind_param("sss", $uuid, $akses, $keterangan);
        if (!$stmtInsert->execute()) {
            throw new RuntimeException("Gagal menyimpan entitas");
        }
        $stmtInsert->close();

        $stmtRef = $Conn->prepare("INSERT INTO akses_referensi (uuid_akses_entitas, id_akses_fitur) VALUES (?, ?)");
        foreach ($standarFitur as $idAksesFitur) {
            $stmtRef->bind_param("si", $uuid, $idAksesFitur);
            if (!$stmtRef->execute()) {
                throw new RuntimeException("Gagal menyimpan referensi fitur");
            }
        }
        $stmtRef->close();

        $Conn->commit();

        $inputLog = addLog($Conn, $SessionIdAkses, $now, "Entitas Akses", "Input Entitas Akses");
        if ($inputLog === "Success") {
            echo '<small class="text-success" id="NotifikasiTambahAksesEntitasBerhasil">Success</small>';
        } else {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan Log</small>';
        }
    } catch (Throwable $e) {
        $Conn->rollback();
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data entitas</small>';
    }