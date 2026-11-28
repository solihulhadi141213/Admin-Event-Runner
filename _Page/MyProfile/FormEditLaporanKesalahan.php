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
    $stmt = $Conn->prepare("SELECT id_bug_report, subjek_laporan, laporan FROM bug_report WHERE id_bug_report = ? LIMIT 1");
    $stmt->bind_param("s", $id_bug_report);
    $stmt->execute();
    $dataBug = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($dataBug)) {
        echo '<div class="row"><div class="col col-md-12 text-center"><small class="text-danger">Data Bug Report Tidak Ditemukan!</small></div></div>';
        exit;
    }

    $subjek_raw = $dataBug['subjek_laporan'] ?? '';
    $laporan_raw = $dataBug['laporan'] ?? '';
    $JumlahSubjek = strlen($subjek_raw);
    $JumlahLaporan = strlen($laporan_raw);
    $subjek_laporan = htmlspecialchars($subjek_raw, ENT_QUOTES, 'UTF-8');
    $laporan = htmlspecialchars($laporan_raw, ENT_QUOTES, 'UTF-8');
?>
<input type="hidden" name="id_bug_report" value="<?php echo htmlspecialchars($dataBug['id_bug_report'], ENT_QUOTES, 'UTF-8'); ?>">
<div class="row mb-3">
    <div class="col-md-4">
        <label for="subjek_laporan_edit">Subjek/Judul <span class="text-danger">*</span></label>
    </div>
    <div class="col-md-8">
        <input type="text" name="subjek_laporan" id="subjek_laporan_edit" class="form-control" value="<?php echo $subjek_laporan; ?>">
        <small class="text-muted" id="PanjangKarakterSubjekEdit">Max: <?php echo $JumlahSubjek; ?>/200</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="laporan_edit">Isi Laporan <span class="text-danger">*</span></label>
    </div>
    <div class="col-md-8">
        <textarea name="laporan" id="laporan_edit" class="form-control"><?php echo $laporan; ?></textarea>
        <small class="text-muted" id="PanjangKarakterLaporanEdit">Max: <?php echo $JumlahLaporan; ?>/500</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="lapiran_edit">Lampiran</label>
    </div>
    <div class="col-md-8">
        <input type="file" name="lampiran" id="lapiran_edit" class="form-control">
        <small class="text-muted">File lampiran tidak lebih dari 2 Mb (JPG, JPEG, PNG dan GIF)</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4"></div>
    <div class="col-md-8">
        <small class="text-muted">Pastikan informasi laporan kesalahan yang anda input sudah sesuai.</small>
    </div>
</div>
<script>
    // Validasi Form Laporan
    $('#subjek_laporan_edit').on('input', function() {
        var val = $(this).val();
        if (val.length > 200) {
            val = val.substring(0, 200);
            $(this).val(val);
        }
        $('#PanjangKarakterSubjekEdit').text('Max: ' + val.length + '/200');
    });

    $('#laporan_edit').on('input', function() {
        var val = $(this).val();
        if (val.length > 500) {
            val = val.substring(0, 500);
            $(this).val(val);
        }
        $('#PanjangKarakterLaporanEdit').text('Max: ' + val.length + '/500');
    });
</script>
