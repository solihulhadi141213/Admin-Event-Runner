<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";
    
    //Sesi akses tidak boleh kosong
    if(empty($SessionIdAkses)){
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
    if(empty($_POST['id_event'])){
       echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                        <small>ID Event Tidak Boleh Kosng!</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }
    //Buat Variabel
    $id_event=validateAndSanitizeInput($_POST['id_event']);

    //Buka Detail Event Menggunakan prepared statment
    $Qry = $Conn->prepare("SELECT * FROM event WHERE id_event = ?");
    $Qry->bind_param("s", $id_event);
    if (!$Qry->execute()) {
        $error=$Conn->error;
        echo '
            <div class="row mb-3">
                <div class="col-md-12">
                    <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                        <small>ID Event Tidak Boleh Kosng! '.$error.'</small>
                    </div>
                </div>
            </div>
        ';
        exit;
    }
    $Result = $Qry->get_result();
    $Data = $Result->fetch_assoc();
    $Qry->close();

    //Buat Variabel
    $tanggal_mulai          = $Data['tanggal_mulai'];
    $tanggal_selesai        = $Data['tanggal_selesai'];
    $mulai_pendaftaran      = $Data['mulai_pendaftaran'];
    $selesai_pendaftaran    = $Data['selesai_pendaftaran'];
    $nama_event             = $Data['nama_event'];
    $keterangan             = $Data['keterangan'];
    $poster                 = $Data['poster'];
    $rute                   = $Data['rute'];
    $sertifikat             = $Data['sertifikat'];

    //Tanggal sekarang
    $now=date('Y-m-d H:i');

    //Label status
    if($now<$tanggal_mulai){
        $LabelStatus='<code class="text text-warning">Coming Soon</code>';
    }else{
        if($now>$tanggal_selesai){
            $LabelStatus='<code class="text text-danger">Expired</code>';
        }else{
            $LabelStatus='<code class="text text-success">Ongoing</code>';
        }
    }
    $poster_url = "$base_url/ImageProxy.php?dir=Poster&filename=$poster";
    echo '
        <div class="row mb-3">
            <div class="col-md-2 text-center">
                <img src="' . htmlspecialchars($poster_url) . '" alt="Poster Event" class="img-fluid rounded-circle" width="70%">
            </div>
            <div class="col-md-10">
                <div class="row mb-3 border-1 border-bottom">
                    <div class="col-12 mb-3">
                        <small>Keterangan :</small><br>
                        <small class="text-grayish">'.$keterangan.'</small>
                    </div>
                </div>
                <div class="row md-3">
                    <div class="col-md-6">
                        <div class="row mb-2">
                            <div class="col-4"><small>Nama Event</small></div>
                            <div class="col-1"><small>:</small></div>
                            <div class="col-7"><small class="text-grayish">'.$nama_event.'</small></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><small>Mulai Event</small></div>
                            <div class="col-1"><small>:</small></div>
                            <div class="col-7"><small class="text-grayish">'.date('d/m/Y H:i', strtotime($tanggal_mulai)).'</small></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><small>Selesai Event</small></div>
                            <div class="col-1"><small>:</small></div>
                            <div class="col-7"><small class="text-grayish">'.date('d/m/Y H:i', strtotime($tanggal_selesai)).'</small></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="row mb-2">
                            <div class="col-4"><small>Mulai Pendaftaran</small></div>
                            <div class="col-1"><small>:</small></div>
                            <div class="col-7"><small class="text-grayish">'.date('d/m/Y H:i', strtotime($mulai_pendaftaran)).'</small></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><small>Selesai Pendaftaran</small></div>
                            <div class="col-1"><small>:</small></div>
                            <div class="col-7"><small class="text-grayish">'.date('d/m/Y H:i', strtotime($selesai_pendaftaran)).'</small></div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-4"><small>Status</small></div>
                            <div class="col-1"><small>:</small></div>
                            <div class="col-7"><small class="text-grayish">'.$LabelStatus.'</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    ';
?>