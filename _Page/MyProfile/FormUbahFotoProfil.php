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
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="foto_saya">Upload Foto Profil Baru <span class="text-danger">*</span></label>
        <input type="file" name="foto_saya" id="foto_saya" class="form-control">
        <small class="text-muted" id="ValidasiFileFoto">
            Pastikan foto yang anda upload tidak lebih dari 2 Mb (PNG, JPG, JPEG, GIF)
        </small>
        <div id="error-message"></div>
    </div>
</div>
<script>
    $(document).ready(function() {
        $('#foto_saya').on('change', function() {
            var file = this.files[0];
            if (!file) {
                $('#error-message').html('');
                return;
            }
            var fileType = file.type;
            var fileSize = file.size;
            var validImageTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/gif'];

            if ($.inArray(fileType, validImageTypes) < 0) {
                $('#error-message').html('<small class="text-danger">Format file tidak valid. Harap unggah file dengan format PNG, JPG, JPEG, atau GIF.</small>');
                this.value = '';
            } else if (fileSize > 2 * 1024 * 1024) {
                $('#error-message').html('<small class="text-danger">Ukuran file melebihi 2 MB. Harap unggah file yang lebih kecil.</small>');
                this.value = '';
            } else {
                $('#error-message').html('<small class="text-success">File siap di upload</small>');
            }
        });
    });
</script>
