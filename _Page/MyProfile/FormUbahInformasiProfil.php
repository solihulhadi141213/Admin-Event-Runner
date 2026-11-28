<?php
    // Koneksi
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    if (empty($SessionIdAkses)) {
        echo '<div class="row mb-3"><div class="col-md-12 text-center text-danger">Sessi Login Sudah Berakhir, Silahkan Login Ulang Terlebih Dulu</div></div>';
        exit;
    }

    // Ambil data profil dalam 1 query menggunakan Prepared Statement
    $stmt = $Conn->prepare("SELECT nama_akses, kontak_akses, email_akses FROM akses WHERE id_akses = ? LIMIT 1");
    $stmt->bind_param("s", $SessionIdAkses);
    $stmt->execute();
    $dataProfil = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $nama = htmlspecialchars($dataProfil['nama_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $kontak = htmlspecialchars($dataProfil['kontak_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($dataProfil['email_akses'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="nama_akses">Nama Lengkap <span class="text-danger">*</span></label>
    </div>
    <div class="col-md-8">
        <input type="text" name="nama_akses" id="nama_akses" class="form-control" value="<?php echo $nama; ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="kontak_akses">Nomor Kontak <span class="text-danger">*</span></label>
    </div>
    <div class="col-md-8">
        <input type="text" name="kontak_akses" id="kontak_akses" class="form-control" value="<?php echo $kontak; ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="email">Email <span class="text-danger">*</span></label>
    </div>
    <div class="col-md-8">
        <input type="email" name="email" id="email" class="form-control" value="<?php echo $email; ?>">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <small class="text-muted">Pastikan informasi profil yang anda input sudah sesuai.</small>
    </div>
</div>
<script>
    $('#kontak_akses').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
</script>
