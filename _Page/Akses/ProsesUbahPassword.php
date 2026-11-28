<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/SettingGeneral.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set('Asia/Jakarta');
    $now = date('Y-m-d H:i:s');

    if (empty($SessionIdAkses)) {
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
        exit;
    }
    if (empty($_POST['id_akses'])) {
        echo '<small class="text-danger">ID Akses tidak boleh kosong</small>';
        exit;
    }
    if (empty($_POST['password1'])) {
        echo '<small class="text-danger">Password tidak boleh kosong</small>';
        exit;
    }
    if ($_POST['password1'] !== ($_POST['password2'] ?? '')) {
        echo '<small class="text-danger">Password tidak sama</small>';
        exit;
    }

    $password_raw = (string)$_POST['password1'];
    $JumlahKarakterPassword = strlen($password_raw);
    if ($JumlahKarakterPassword > 20 || $JumlahKarakterPassword < 6 || !preg_match("/^[a-zA-Z0-9]*$/", $password_raw)) {
        echo '<small class="text-danger">Password hanya boleh terdiri dari 6-20 karakter numerik dan huruf</small>';
        exit;
    }

    $id_akses = validateAndSanitizeInput($_POST['id_akses']);
    $passwordHash = password_hash(validateAndSanitizeInput($password_raw), PASSWORD_DEFAULT);

    // Update password menggunakan Prepared Statement
    $stmtUpdate = $Conn->prepare("UPDATE akses SET password = ?, datetime_update = ? WHERE id_akses = ?");
    $stmtUpdate->bind_param("sss", $passwordHash, $now, $id_akses);
    $updateOk = $stmtUpdate->execute();
    $stmtUpdate->close();

    if ($updateOk) {
        $InputLog = addLog($Conn, $SessionIdAkses, $now, "Akses", "Ubah Password Akses");
        if ($InputLog === "Success") {
            echo '<small class="text-success" id="NotifikasiUbahPasswordBerhasil">Success</small>';
        } else {
            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan log aktivitas</small>';
        }
    } else {
        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data</small>';
    }
?>
