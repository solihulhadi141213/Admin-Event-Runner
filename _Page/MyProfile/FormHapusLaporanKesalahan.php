<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/Session.php";
    include "../../_Config/GlobalFunction.php";

    if (empty($SessionIdAkses)) {
        echo '<div class="row"><div class="col col-md-12 text-center"><small class="text-danger">Sesi Akses Sudah Habis, Silahkan Login Ulang</small></div></div>';
        exit;
    }
    if (empty($_POST['id_bug_report'])) {
        echo '<div class="row"><div class="col col-md-12 text-center"><small class="text-danger">ID Bug Report Tidak Boleh Kosong!</small></div></div>';
        exit;
    }

    $id_bug_report = validateAndSanitizeInput($_POST['id_bug_report']);

    // Ambil data bug_report dalam 1 query menggunakan Prepared Statement
    $stmt = $Conn->prepare("SELECT id_bug_report, tanggal_report, nama, subjek_laporan, laporan FROM bug_report WHERE id_bug_report = ? LIMIT 1");
    $stmt->bind_param("s", $id_bug_report);
    $stmt->execute();
    $dataBug = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($dataBug)) {
        echo '<div class="row"><div class="col col-md-12 text-center"><small class="text-danger">Data Bug Report Tidak Ditemukan!</small></div></div>';
        exit;
    }

    $tanggal_report = !empty($dataBug['tanggal_report']) ? date('d/m/Y H:i:s T', strtotime($dataBug['tanggal_report'])) : '-';
    $nama = htmlspecialchars($dataBug['nama'] ?? '', ENT_QUOTES, 'UTF-8');
    $subjek_laporan = htmlspecialchars($dataBug['subjek_laporan'] ?? '', ENT_QUOTES, 'UTF-8');
    $laporan = htmlspecialchars($dataBug['laporan'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<input type="hidden" name="id_bug_report" value="<?php echo htmlspecialchars($dataBug['id_bug_report'], ENT_QUOTES, 'UTF-8'); ?>">
<div class="row mb-3">
    <div class="col col-md-4">Tanggal Report</div>
    <div class="col col-md-8"><small class="text-muted"><?php echo $tanggal_report; ?></small></div>
</div>
<div class="row mb-3">
    <div class="col col-md-4">Nama Pelapor</div>
    <div class="col col-md-8"><small class="text-muted"><?php echo $nama; ?></small></div>
</div>
<div class="row mb-3">
    <div class="col col-md-4">Subjek</div>
    <div class="col col-md-8"><small class="text-muted"><?php echo $subjek_laporan; ?></small></div>
</div>
<div class="row mb-3">
    <div class="col col-md-4">Laporan</div>
    <div class="col col-md-8"><small class="text-muted"><?php echo $laporan; ?></small></div>
</div>
<div class="row">
    <div class="col col-md-12 text-center">
        <small class="text-danger">Apakah anda yakin akan menghapus laporan ini?</small>
    </div>
</div>
