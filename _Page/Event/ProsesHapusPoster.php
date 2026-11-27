<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";
    
    //Time Zone
    date_default_timezone_set('Asia/Jakarta');
    
    //Time Now Tmp
    $now=date('Y-m-d H:i:s');
    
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
    //Validasi id_event_poster tidak boleh kosong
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
    $id_event_poster=validateAndSanitizeInput($_POST['id_event_poster']);
    $poster_event=GetDetailData($Conn,'event_poster','id_event_poster',$id_event_poster,'poster_event');
    $path_poster= '../../assets/img/Poster/'.$poster_event.'';
    $HapusEvent = mysqli_query($Conn, "DELETE FROM event_poster WHERE id_event_poster='$id_event_poster'") or die(mysqli_error($Conn));
    if ($HapusEvent) {
        unlink($path_poster);
        echo '<span class="text-success" id="NotifikasiHapusPosterBerhasil">Success</span>';
    }else{
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-danger border-1 alert-dismissible fade show" role="alert">
                        <small>Terjadi kesalahan pada saat menghapus data</small>
                    </div>
                </div>
            </div>
        ';
    }
?>