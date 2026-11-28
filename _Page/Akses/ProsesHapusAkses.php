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

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);

    // Ambil nama file foto sebelum data dihapus
    $stmtInfo = $Conn->prepare("SELECT image_akses FROM akses WHERE id_akses = ? LIMIT 1");
    $stmtInfo->bind_param("s", $id_akses);
    $stmtInfo->execute();
    $infoRow = $stmtInfo->get_result()->fetch_assoc();
    $stmtInfo->close();
    $image_akses = $infoRow['image_akses'] ?? '';

    // Hapus data akses dan izin terkait menggunakan Prepared Statement
    $stmtDelAkses = $Conn->prepare("DELETE FROM akses WHERE id_akses = ?");
    $stmtDelAkses->bind_param("s", $id_akses);
    $hapusAkses = $stmtDelAkses->execute();
    $stmtDelAkses->close();

    if (!$hapusAkses) {
        echo '<small class="text-danger">Hapus Data Gagal</small>';
        exit;
    }

    $stmtDelIzin = $Conn->prepare("DELETE FROM akses_ijin WHERE id_akses = ?");
    $stmtDelIzin->bind_param("s", $id_akses);
    $hapusIzin = $stmtDelIzin->execute();
    $stmtDelIzin->close();

    if (!$hapusIzin) {
        echo '<small class="text-danger">Hapus Data Izin Akses Gagal</small>';
        exit;
    }

    // Hapus file foto jika ada
    if (!empty($image_akses)) {
        $file = __DIR__ . '/../../assets/img/User/' . basename($image_akses);
        if (is_file($file) && !unlink($file)) {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menghapus file</small>';
            exit;
        }
    }

    // Simpan log aktivitas
    $InputLog = addLog($Conn, $SessionIdAkses, $now, "Akses", "Hapus Akses");
    if ($InputLog === "Success") {
        echo '<small class="text-success" id="NotifikasiHapusAksesBerhasil">Success</small>';
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan log aktivitas</small>';
    }
?>
