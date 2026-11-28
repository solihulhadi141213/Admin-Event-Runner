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
    <div class="col col-md-4">
        <label for="nama_akses_edit">
            <small>Nama Lengkap <span class="text-danger">*</span></small>
        </label>
    </div>
    <div class="col-md-8">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="nama_akses" id="nama_akses_edit" class="form-control" value="<?php echo $nama_akses; ?>">
            <span class="input-group-text">
                <small class="text-dark" id="nama_akses_edit_length">0/100</small>
            </span>
        </div>
        <small class="text-muted">Nama lengkap pengguna</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col col-md-4">
        <label for="kontak_akses_edit">
            <small>No Kontak/HP <span class="text-danger">*</span></small>
        </label>
    </div>
    <div class="col-md-8">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-phone"></i></span>
            <input type="text" name="kontak_akses" id="kontak_akses_edit" class="form-control" placeholder="62" value="<?php echo $kontak_akses; ?>">
            <span class="input-group-text">
                <small class="text-dark" id="kontak_akses_edit_length">0/20</small>
            </span>
        </div>
        <small class="text-muted">Kontak/HP yang bisa dihubungi</small>
    </div>
</div>
<div class="row mb-3">
    <div class="col col-md-4">
        <label for="email_akses_edit">
            <small>Email <span class="text-danger">*</span></small>
        </label>
    </div>
    <div class="col-md-8">
        <div class="input-group">
            <span class="input-group-text"><small><i class="bi bi-envelope"></i></small></span>
            <input type="email" name="email_akses" id="email_akses_edit" class="form-control" value="<?php echo $email_akses; ?>">
        </div>
        <small class="text-muted">Alamat email pengguna yang valid</small>
    </div>
</div>
<script>
    // Validasi Form Edit Akses
    var nama_akses_edit_max_length = 100;
    var kontak_akses_edit_max_length = 20;
    function updateCharCountNamaAksesEdit() {
        var charCount = $('#nama_akses_edit').val().length;
        $('#nama_akses_edit_length').text(charCount + '/' + nama_akses_edit_max_length);
    }
    function updateCharCountKontakAksesEdit() {
        var charCount = $('#kontak_akses_edit').val().length;
        $('#kontak_akses_edit_length').text(charCount + '/' + kontak_akses_edit_max_length);
    }
    function restrictInput2(value) {
        return value.replace(/[^a-zA-Z\s]/g, '');
    }
    function restrictNumberInput2(value) {
        return value.replace(/[^0-9\s]/g, '');
    }
    updateCharCountNamaAksesEdit();
    updateCharCountKontakAksesEdit();
    $('#nama_akses_edit').on('input change', function() {
        var currentValue = restrictInput2($(this).val());
        if (currentValue.length > nama_akses_edit_max_length) {
            currentValue = currentValue.substring(0, nama_akses_edit_max_length);
        }
        $(this).val(currentValue);
        updateCharCountNamaAksesEdit();
    });
    $('#kontak_akses_edit').on('input change', function() {
        var currentValue = restrictNumberInput2($(this).val());
        if (currentValue.length > kontak_akses_edit_max_length) {
            currentValue = currentValue.substring(0, kontak_akses_edit_max_length);
        }
        $(this).val(currentValue);
        updateCharCountKontakAksesEdit();
    });
</script>
