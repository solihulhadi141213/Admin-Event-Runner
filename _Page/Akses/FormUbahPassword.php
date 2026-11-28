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

    // Validasi keberadaan id_akses menggunakan Prepared Statement
    $stmt = $Conn->prepare("SELECT id_akses FROM akses WHERE id_akses = ? LIMIT 1");
    $stmt->bind_param("s", $id_akses);
    $stmt->execute();
    $dataAkses = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($dataAkses)) {
        echo '<div class="row"><div class="col-md-12 mb-3 text-center"><small class="text-danger">Data Akses Tidak Ditemukan</small></div></div>';
        exit;
    }
?>
<input type="hidden" name="id_akses" id="id_akses_edit" value="<?php echo htmlspecialchars($id_akses, ENT_QUOTES, 'UTF-8'); ?>">
<div class="row">
    <div class="col-md-12 mb-3">
        <label for="password1_edit">
            <small>Password Baru <span class="text-danger">*</span></small>
        </label>
        <div class="input-group">
            <span class="input-group-text">
                <small><i class="bi bi-key"></i></small>
            </span>
            <input type="password" name="password1" id="password1_edit" class="form-control">
            <span class="input-group-text">
                <small class="text-dark" id="password1_edit_length">0/20</small>
            </span>
        </div>
        <small class="text-muted">Password terdiri dari 6-20 karakter angka dan huruf</small>
    </div>
    <div class="col-md-12 mb-3">
        <label for="password2_edit">
            <small>Ulangi Password <span class="text-danger">*</span></small>
        </label>
        <div class="input-group">
            <span class="input-group-text">
                <small><i class="bi bi-key"></i></small>
            </span>
            <input type="password" name="password2" id="password2_edit" class="form-control">
        </div>
        <div class="form-check mt-1">
            <input class="form-check-input" type="checkbox" value="Tampilkan" id="TampilkanPassword2" name="TampilkanPassword2">
            <label class="form-check-label" for="TampilkanPassword2">
                <small class="text-muted">Tampilkan Password</small>
            </label>
        </div>
    </div>
</div>
<script>
    // Kondisi saat tampilkan password
    $('#TampilkanPassword2').click(function() {
        if ($(this).is(':checked')) {
            $('#password1_edit').attr('type', 'text');
            $('#password2_edit').attr('type', 'text');
        } else {
            $('#password1_edit').attr('type', 'password');
            $('#password2_edit').attr('type', 'password');
        }
    });
    var password1_edit_max_length = 20;
    function updateCharCountPasswordAkses1_edit() {
        var charCount = $('#password1_edit').val().length;
        $('#password1_edit_length').text(charCount + '/' + password1_edit_max_length);
    }
    updateCharCountPasswordAkses1_edit();
    $('#password1_edit').on('input change', function() {
        var currentValue = $(this).val();
        if (currentValue.length > password1_edit_max_length) {
            currentValue = currentValue.substring(0, password1_edit_max_length);
        }
        $(this).val(currentValue);
        updateCharCountPasswordAkses1_edit();
    });
</script>
