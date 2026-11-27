<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";

    if (empty($SessionIdAkses)) {
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                        <small>Sesi akses sudah berakhir. Silahkan Login Ulang!</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }
    if (empty($_POST['id_event'])) {
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                        <small>ID Event Tidak Boleh Kosong!</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }
    $id_event = validateAndSanitizeInput($_POST['id_event']);
    echo '
        <div class="row mb-3">
            <div class="col-md-2">
                <button type="button" class="btn btn-md btn-outline-primary btn-rounded btn-block" data-bs-toggle="modal" data-bs-target="#ModalTambahPoster" data-id="'.$id_event.'">
                    <i class="bi bi-plus"></i> Poster
                </button>
            </div>
        </div>
    ';
    //Hitung poster
    $jumlah_poster=mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_poster FROM event_poster WHERE id_event='$id_event'"));
    if(empty($jumlah_poster)){
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-danger border-1 alert-dismissible fade show" role="alert">
                        <small>Belum ada poster lainnya, silahkan tambahkan terlebih dulu disini!</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }

    echo '<div class="row mb-3">';

    $query = mysqli_query($Conn, "SELECT * FROM event_poster WHERE id_event='$id_event'");
    while ($data = mysqli_fetch_array($query)) {
        $id_event_poster= $data['id_event_poster'];
        $id_event= $data['id_event'];
        $poster_event= $data['poster_event'];
        $poster_url = "$base_url/ImageProxy.php?dir=Poster&filename=$poster_event";
        echo '
            <div class="col-md-2 mb-3">
                <div class="position-relative d-inline-block w-100">
                    <img src="' . htmlspecialchars($poster_url) . '" 
                        alt="Poster Event" 
                        class="img-fluid rounded" 
                        width="100%">
                    
                    <!-- Tombol Hapus Floating -->
                    <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1" data-bs-toggle="modal" data-bs-target="#ModalHapusPoster" data-id="'.$id_event_poster.'">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        ';
    }
    echo '</div>';
?>
