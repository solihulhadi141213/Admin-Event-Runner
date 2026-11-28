<?php
    date_default_timezone_set('Asia/Jakarta');

    if (empty($_GET['id_akses'])) {
        echo '<div class="row"><div class="col-md-6 mb-3"><small class="text-danger">Access ID Data Undefined.</small></div></div>';
        return;
    }

    $id_akses = validateAndSanitizeInput($_GET['id_akses']);

    // Ambil detail akses menggunakan Prepared Statement
    $stmt = $Conn->prepare("SELECT nama_akses, kontak_akses, email_akses FROM akses WHERE id_akses = ? LIMIT 1");
    $stmt->bind_param("s", $id_akses);
    $stmt->execute();
    $DataDetailAkses = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($DataDetailAkses)) {
        echo '<div class="row"><div class="col-md-6 mb-3"><small class="text-danger">Data Akses Tidak Ditemukan.</small></div></div>';
        return;
    }

    $nama_akses = htmlspecialchars($DataDetailAkses['nama_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $kontak_akses = htmlspecialchars($DataDetailAkses['kontak_akses'] ?? '', ENT_QUOTES, 'UTF-8');
    $email_akses = htmlspecialchars($DataDetailAkses['email_akses'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<form action="javascript:void(0);" id="ProsesEditAkses123">
    <div class="card mt-5">
        <div class="card-header">
            <div class="row">
                <div class="col-md-10">
                    <h4>Edit Profile</h4>
                </div>
                <div class="col-md-2">
                    <a href="index.php?Page=MyProfile" class="btn btn-md btn-block btn-dark">
                        <i class="bi bi-arrow-90deg-left"></i> Kembali
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            <input type="hidden" name="id_akses" id="id_akses_edit" value="<?php echo htmlspecialchars($id_akses, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="row mt-3">
                <div class="col-md-3">
                    <label for="nama_akses_edit">Nama Lengkap <span class="text-danger">*</span></label>
                </div>
                <div class="col-md-9">
                    <input type="text" name="nama_akses" id="nama_akses_edit" class="form-control" value="<?php echo $nama_akses; ?>" autofocus>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-3">
                    <label for="kontak_akses_edit">Nomor Kontak <span class="text-danger">*</span></label>
                </div>
                <div class="col-md-9">
                    <input type="text" name="kontak_akses" id="kontak_akses_edit" class="form-control" value="<?php echo $kontak_akses; ?>">
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-3">
                    <label for="email_akses_edit">Alamat Email <span class="text-danger">*</span></label>
                </div>
                <div class="col-md-9">
                    <input type="email" name="email_akses" id="email_akses_edit" class="form-control" value="<?php echo $email_akses; ?>">
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-3">
                    <label for="image_akses_edit">Photo Profile</label>
                </div>
                <div class="col-md-9">
                    <input type="file" name="image_akses" id="image_akses_edit" class="form-control">
                    <small class="text-muted">Maksimal file 2 Mb (PNG, JPG, JPEG, GIF)</small>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-3"></div>
                <div class="col-md-9" id="NotifikasiEditProfile">
                    <small class="text-primary">Pastikan bahwa data yang anda input sudah sesuai</small>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-md btn-primary">
                <i class="bi bi-save"></i> Simpan
            </button>
        </div>
    </div>
</form>
