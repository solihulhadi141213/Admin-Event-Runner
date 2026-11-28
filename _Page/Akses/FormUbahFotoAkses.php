<?php
    // Koneksi
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    // Harus Login Terlebih Dulu
    if (empty($SessionIdAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Sesi Login Sudah Berakhir, Silahkan Login Ulang!</small></div></div>';
        exit;
    }

    // Tangkap id_akses
    if (empty($_POST['id_akses'])) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">ID Akses Tidak Boleh Kosong</small></div></div>';
        exit;
    }

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);

    // Ambil data akses dalam 1 query menggunakan Prepared Statement
    $stmt = $Conn->prepare("SELECT nama_akses, kontak_akses, email_akses FROM akses WHERE id_akses = ? LIMIT 1");
    $stmt->bind_param("s", $id_akses);
    $stmt->execute();
    $dataAkses = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($dataAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Data Akses Tidak Ditemukan</small></div></div>';
        exit;
    }

    $nama_akses = htmlspecialchars($dataAkses['nama_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $kontak_akses = htmlspecialchars($dataAkses['kontak_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $email_akses = htmlspecialchars($dataAkses['email_akses'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<input type="hidden" name="id_akses" id="id_akses_edit" value="<?php echo htmlspecialchars($id_akses, ENT_QUOTES, 'UTF-8'); ?>">
<div class="row mb-3">
    <div class="col-md-12 border-1 border-bottom">
        <div class="row mb-3">
            <div class="col col-md-4"><small>Nama Lengkap</small></div>
            <div class="col col-md-8"><small class="text-muted"><?php echo $nama_akses; ?></small></div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small>No.Kontak/HP</small></div>
            <div class="col col-md-8"><small class="text-muted"><?php echo $kontak_akses; ?></small></div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small>Email</small></div>
            <div class="col col-md-8"><small class="text-muted"><?php echo $email_akses; ?></small></div>
        </div>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="image_akses_edit">
            <small>Upload Foto <span class="text-danger">*</span></small>
        </label>
        <input type="file" name="image_akses" id="image_akses_edit" class="form-control">
        <small class="text-muted">Maximum File 2 Mb (PNG, JPG, JPEG, GIF)</small>
    </div>
</div>
