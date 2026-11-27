<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";

    if(empty($SessionIdAkses)){
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-danger border-1 alert-dismissible fade show" role="alert">
                        <small>Sesi akses sudah berakhir. Silahkan Login Ulang!</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }
    if(empty($_POST['id_event_poster'])){
       echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-danger border-1 alert-dismissible fade show" role="alert">
                        <small>ID Poster Tidak Boleh Kosong!</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }

    //Buat Variabel
    $id_event_poster=validateAndSanitizeInput($_POST['id_event_poster']);
    $poster_event=GetDetailData($Conn,'event_poster','id_event_poster',$id_event_poster,'poster_event');
    $poster_url = "$base_url/ImageProxy.php?dir=Poster&filename=$poster_event";
    echo '
        <input type="hidden" name="id_event_poster" value="'.$id_event_poster.'">
        <div class="row mb-3">
            <div class="col-12">
                <img src="' . htmlspecialchars($poster_url) . '" alt="Poster Event" class="img-fluid rounded" width="100%">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-12 text-center">
                <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                    <b>Apakah anda yakin akan menghapus poster tersebut?</b>
                </div>
            </div>
        </div>
    ';
?>
