<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    if(empty($SessionIdAkses)){
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                Sesi Akses Sudah Berakhir, Silahkan Login Uang!
            </div>
        ';
        exit;
    }
    if(empty($_POST['kode_transaksi'])){
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                Kode Transaksi Tidak Boleh Kosong!
            </div>
        ';
        exit;
    }

    $kode_transaksi=$_POST['kode_transaksi'];
    $status_transaksi=GetDetailData($Conn, 'transaksi', 'kode_transaksi', $kode_transaksi, 'status');

    //Routing Status
    $status_lunas="";
    $status_pending="";
    if($status_transaksi=="Lunas"){
        $status_lunas="selected";
    }
    if($status_transaksi=="Pending"){
        $status_pending="selected";
    }
    echo '
        <input type="hidden" name="kode_transaksi" value="'.$kode_transaksi.'">
        <div class="row mb-3">
            <div class="col-12">
                <label for="update_status_transaksi">
                    <small>Status Transaksi</small>
                </label>
                <select class="form-control" name="status" id="update_status_transaksi">
                    <option value="">Pilih</option>
                    <option '.$status_lunas.' value="Lunas">Lunas</option>
                    <option '.$status_pending.' value="Pending">Pending</option>
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-warning">
                    <b>Penting!</b><br>
                    Berhati-hatilah menggunakan fitur ini!
                </div>
            </div>
        </div>
    ';
?>