<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    //Keterangan Waktu
    date_default_timezone_set('Asia/Jakarta');
    $now = date('Y-m-d H:i:s');

    // Sesi Akses
    if (empty($SessionIdAkses)) {
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                Sesi Akses Sudah Berakhir, Silahkan Login Ulang!
            </div>
        ';
        exit;
    }
    if (empty($_POST['kode_transaksi'])) {
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                Kode Transaksi Tidak Boleh Kosong!
            </div>
        ';
        exit;
    }
    if (empty($_POST['status'])) {
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                Status Transaksi Tidak Boleh Kosong!
            </div>
        ';
        exit;
    }

    //Buat Variabel
    $kode_transaksi = $_POST['kode_transaksi'];
    $status = $_POST['status'];

    // Mulai transaksi
    $Conn->begin_transaction();

    try {
        // Update Tabel Transaksi
        $sql_transaksi = "UPDATE transaksi SET status = ? WHERE kode_transaksi = ?";
        $stmt_transaksi = $Conn->prepare($sql_transaksi);
        $stmt_transaksi->bind_param('ss', $status, $kode_transaksi);
        if (!$stmt_transaksi->execute()) {
            throw new Exception("Gagal update tabel Transaksi");
        }

        // Update Event Peserta
        $sql_peserta = "UPDATE event_peserta SET status = ? WHERE kode_transaksi = ?";
        $stmt_peserta = $Conn->prepare($sql_peserta);
        $stmt_peserta->bind_param('ss', $status, $kode_transaksi);
        if (!$stmt_peserta->execute()) {
            throw new Exception("Gagal update tabel Event Peserta");
        }

        // Update Transaksi Payment
        $sql_payment = "UPDATE transaksi_payment SET status = ? WHERE kode_transaksi = ?";
        $stmt_payment = $Conn->prepare($sql_payment);
        $stmt_payment->bind_param('ss', $status, $kode_transaksi);
        if (!$stmt_payment->execute()) {
            throw new Exception("Gagal update tabel Transaksi Payment");
        }

        // Semua berhasil → commit
        $Conn->commit();

        echo '
            <div class="alert alert-success border-1 alert-dismissible fade show" role="alert">
                <span id="NotifikasiUpdatePesertaManualBerhasil">Success</span>
            </div>
        ';

    } catch (Exception $e) {
        // Jika ada error → rollback
        $Conn->rollback();

        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                '.$e->getMessage().'
            </div>
        ';
    }
?>
