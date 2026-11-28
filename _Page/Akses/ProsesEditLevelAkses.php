<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');
    $now = date('Y-m-d H:i:s');

    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang</small>';
        exit;
    }
    if (empty($_POST['id_akses'])) {
        echo '<small class="text-danger">ID Akses tidak boleh kosong</small>';
        exit;
    }
    if (empty($_POST['akses'])) {
        echo '<small class="text-danger">Level Akses tidak boleh kosong</small>';
        exit;
    }

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);
    $akses = validateAndSanitizeInput($_POST['akses']);

    // Update Level Akses menggunakan Prepared Statement
    $stmtUpdate = $Conn->prepare("UPDATE akses SET akses = ?, datetime_update = ? WHERE id_akses = ?");
    $stmtUpdate->bind_param("sss", $akses, $now, $id_akses);
    $updateOk = $stmtUpdate->execute();
    $stmtUpdate->close();

    if (!$updateOk) {
        echo '<small class="text-danger">Terjadi kesalahan pada saat memperbarui level akses</small>';
        exit;
    }

    // Hapus role lama menggunakan Prepared Statement
    $stmtDel = $Conn->prepare("DELETE FROM akses_ijin WHERE id_akses = ?");
    $stmtDel->bind_param("s", $id_akses);
    $delOk = $stmtDel->execute();
    $stmtDel->close();

    if (!$delOk) {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menghapus ijin akses</small>';
        exit;
    }

    // Ambil uuid_akses_entitas dan salin izin dalam 1 query INSERT-SELECT
    $stmtEntitas = $Conn->prepare("SELECT uuid_akses_entitas FROM akses_entitas WHERE akses = ? LIMIT 1");
    $stmtEntitas->bind_param("s", $akses);
    $stmtEntitas->execute();
    $entitasRow = $stmtEntitas->get_result()->fetch_assoc();
    $stmtEntitas->close();

    $uuid_akses_entitas = $entitasRow['uuid_akses_entitas'] ?? '';
    if (!empty($uuid_akses_entitas)) {
        $stmtIzin = $Conn->prepare(
            "INSERT INTO akses_ijin (id_akses, id_akses_fitur, kode, nama, kategori)
             SELECT ?, ar.id_akses_fitur, af.kode, af.nama, af.kategori
             FROM akses_referensi ar
             INNER JOIN akses_fitur af ON ar.id_akses_fitur = af.id_akses_fitur
             WHERE ar.uuid_akses_entitas = ? AND af.kode IS NOT NULL AND af.kode != ''"
        );
        $stmtIzin->bind_param("ss", $id_akses, $uuid_akses_entitas);
        $izinOk = $stmtIzin->execute();
        $stmtIzin->close();

        if (!$izinOk) {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data ijin akses</small>';
            exit;
        }
    }

    $InputLog = addLog($Conn, $SessionIdAkses, $now, "Akses", "Edit Level Akses");
    if ($InputLog === "Success") {
        echo '<small class="text-success" id="NotifikasiEditLevelAksesBerhasil">Success</small>';
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan log aktivitas</small>';
    }
?>
