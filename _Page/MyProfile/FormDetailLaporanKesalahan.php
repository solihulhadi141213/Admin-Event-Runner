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

    // Ambil seluruh data bug_report dalam 1 query menggunakan Prepared Statement
    $stmt = $Conn->prepare(
        "SELECT id_bug_report, tanggal_report, nama, subjek_laporan, laporan, lampiran, status, petugas
         FROM bug_report WHERE id_bug_report = ? LIMIT 1"
    );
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
    $lampiran_raw = !empty($dataBug['lampiran']) ? basename($dataBug['lampiran']) : '';
    $lampiran = htmlspecialchars($lampiran_raw, ENT_QUOTES, 'UTF-8');
    $status = $dataBug['status'] ?? '';
    $petugas = $dataBug['petugas'] ?? '';

    // Routing Status
    if ($status === "Terkirim") {
        $LabelStatus = '<span class="badge bg-warning">Terkirim</span>';
    } elseif ($status === "Dibaca") {
        $LabelStatus = '<span class="badge bg-info">Dibaca</span>';
    } else {
        $LabelStatus = '<span class="badge bg-success">Selesai</span>';
    }
?>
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
<div class="row mb-3">
    <div class="col col-md-4">Lampiran</div>
    <div class="col col-md-8">
        <small class="text-muted">
            <?php if (empty($lampiran)): ?>
                None
            <?php else: ?>
                <a href="assets/img/Lampiran/<?php echo $lampiran; ?>" target="_blank" class="text-primary">
                    <?php echo $lampiran; ?>
                </a>
            <?php endif; ?>
        </small>
    </div>
</div>
<div class="row mb-3">
    <div class="col col-md-4">Status</div>
    <div class="col col-md-8"><small class="text-muted"><?php echo $LabelStatus; ?></small></div>
</div>
<div class="row mb-3">
    <div class="col col-md-12">Progress</div>
    <div class="col col-md-12">
        <small class="text-muted">
            <?php
                if (empty($petugas)) {
                    echo 'None';
                } else {
                    $petugas_array = json_decode($petugas, true) ?? [];
                    echo '<ol>';
                    foreach ($petugas_array as $petugas_list) {
                        $NamaPetugas = htmlspecialchars($petugas_list['petugas'] ?? '', ENT_QUOTES, 'UTF-8');
                        $TanggalUpdateRaw = $petugas_list['datetime'] ?? '';
                        $TanggalUpdate = !empty($TanggalUpdateRaw) ? date('d/m/Y H:i:s T', strtotime($TanggalUpdateRaw)) : '-';
                        $StatusPerubahan = htmlspecialchars($petugas_list['status'] ?? '', ENT_QUOTES, 'UTF-8');
                        $keterangan = htmlspecialchars($petugas_list['keterangan'] ?? '', ENT_QUOTES, 'UTF-8');
                        echo '<li class="mb-3">';
                        echo '  <b>' . $TanggalUpdate . '</b><br>';
                        echo '  Status : <small class="text-muted">' . $StatusPerubahan . '</small><br>';
                        echo '  Petugas : <small class="text-muted">' . $NamaPetugas . '</small><br>';
                        echo '  Keterangan : <small class="text-muted">' . $keterangan . '</small><br>';
                        echo '</li>';
                    }
                    echo '</ol>';
                }
            ?>
        </small>
    </div>
</div>
