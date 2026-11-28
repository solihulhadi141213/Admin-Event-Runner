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
        echo '<small class="text-danger">ID Akses Tidak Boleh Kosong!</small>';
        exit;
    }
    if (empty($_POST['rules']) || !is_array($_POST['rules'])) {
        echo '<small class="text-danger">Ijin Akses Tidak Boleh Kosong! Setidaknya yang bersangkutan memiliki 1 fitur yang bisa diakses.</small>';
        exit;
    }

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);
    $rules = array_values(array_unique(array_map('intval', $_POST['rules'])));
    $rules = array_filter($rules, static fn($v) => $v > 0);

    if (empty($rules)) {
        echo '<small class="text-danger">Ijin Akses Tidak Boleh Kosong! Setidaknya yang bersangkutan memiliki 1 fitur yang bisa diakses.</small>';
        exit;
    }

    // Hapus izin akses lama menggunakan Prepared Statement
    $stmtDel = $Conn->prepare("DELETE FROM akses_ijin WHERE id_akses = ?");
    $stmtDel->bind_param("s", $id_akses);
    $delOk = $stmtDel->execute();
    $stmtDel->close();

    if (!$delOk) {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menghapus ijin akses lama</small>';
        exit;
    }

    // Salin detail fitur terpilih langsung dari akses_fitur dalam 1 query INSERT-SELECT
    $placeholders = implode(',', array_fill(0, count($rules), '?'));
    $types = 's' . str_repeat('i', count($rules));
    $params = array_merge([$id_akses], $rules);

    $stmtInsert = $Conn->prepare(
        "INSERT INTO akses_ijin (id_akses, id_akses_fitur, kode, nama, kategori)
         SELECT ?, id_akses_fitur, kode, nama, kategori
         FROM akses_fitur
         WHERE id_akses_fitur IN ($placeholders) AND kode IS NOT NULL AND kode != ''"
    );
    $stmtInsert->bind_param($types, ...$params);
    $insertOk = $stmtInsert->execute();
    $stmtInsert->close();

    if (!$insertOk) {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan ijin akses</small>';
        exit;
    }

    $InputLog = addLog($Conn, $SessionIdAkses, $now, "Akses", "Update Ijin Akses");
    if ($InputLog === "Success") {
        echo '<small class="text-success" id="NotifikasiUbahIzinAksesBerhasil">Success</small>';
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan log aktivitas</small>';
    }
?>
