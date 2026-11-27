<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    //Waktu
    date_default_timezone_set('Asia/Jakarta');
    $now=date('Y-m-d H:i:s');
    $date=date('Y-m-d');
    $time=date('H:i:s');
    
    if(empty($SessionIdAkses)){
         echo '
            <div class="alert alert-danger">Sesi Akses Sudah Berakhir! Silahkan Login Ulang!</div>
        ';
        exit;
    }
    //Validasi id_event tidak boleh kosong
    if(empty($_POST['id_event'])){
        echo '
            <div class="alert alert-danger">ID Event Tidak Boleh Kosong!</div>
        ';
        exit;
    }
    //Validasi id_member tidak boleh kosong
    if(empty($_POST['id_member'])){
        echo '
            <div class="alert alert-danger">ID Member Tidak Boleh Kosong!</div>
        ';
        exit;
    }
    //Validasi id_event_kategori tidak boleh kosong
    if(empty($_POST['id_event_kategori'])){
        echo '
            <div class="alert alert-danger">ID Kategori Event Tidak Boleh Kosong!</div>
        ';
        exit;
    }
    //Validasi nama tidak boleh kosong
    if(empty($_POST['nama'])){
        echo '
            <div class="alert alert-danger">Nama Peserta Tidak Boleh Kosong!</div>
        ';
        exit;
    }
    //Validasi email tidak boleh kosong
    if(empty($_POST['email'])){
        echo '
            <div class="alert alert-danger">Email Peserta Tidak Boleh Kosong!</div>
        ';
        exit;
    }

    //Validasi status tidak boleh kosong
    if(empty($_POST['status'])){
        echo '
            <div class="alert alert-danger">Status Pendaftaran Peserta Tidak Boleh Kosong!</div>
        ';
        exit;
    }

    //Buat Variabel Wajib
    $id_event=validateAndSanitizeInput($_POST['id_event']);
    $id_member=validateAndSanitizeInput($_POST['id_member']);
    $id_event_kategori=validateAndSanitizeInput($_POST['id_event_kategori']);
    $nama=validateAndSanitizeInput($_POST['nama']);
    $email=validateAndSanitizeInput($_POST['email']);
    $status=validateAndSanitizeInput($_POST['status']);

    //Cari biaya pendaftaran
    $biaya_pendaftaran=GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'biaya_pendaftaran');

    //Buat id_event_peserta
    $id_event_peserta=GenerateToken(36);

    //inisiasi kategori transaksi
    $kategori='Pendaftaran';
    
    //looping assesment form
    $required_value=0;
    $query = mysqli_query($Conn, "SELECT * FROM event_assesment_form  WHERE id_event='$id_event'");
    while ($data = mysqli_fetch_array($query)) {
        $id_event_assesment_form= $data['id_event_assesment_form'];
        $mandatori= $data['mandatori'];
        if($mandatori==true){
            if(empty($_POST[$id_event_assesment_form])){
                $required_value=$required_value+1;
            }
        }
    }
    
    //Jika ada yang tidak diisi
    if(!empty($required_value)){
         echo '
            <div class="alert alert-danger">Pastikan anda mengisi semua form assesment!</div>
        ';
        exit;
    }

    //Simpan ke event peserta
    $query = "INSERT INTO event_peserta (
        id_event_peserta, 
        id_event, 
        id_event_kategori, 
        id_member, 
        nama, 
        email, 
        biaya_pendaftaran, 
        datetime, 
        status
    ) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $Conn->prepare($query);
    $stmt->bind_param("sssssssss", $id_event_peserta, $id_event, $id_event_kategori, $id_member, $nama, $email, $biaya_pendaftaran, $now, $status);
    if ($stmt->execute()) {
        
        //Menyimpan assesment form
        $jumlah_assesment_form=mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_assesment_form FROM event_assesment_form WHERE id_event='$id_event'"));

        //Looping Dan Simpan
        $assesment_form_success=0;
        $query_assesment = mysqli_query($Conn, "SELECT * FROM event_assesment_form  WHERE id_event='$id_event'");
        while ($data_assesment = mysqli_fetch_array($query_assesment)) {
            $id_event_assesment_form= $data_assesment['id_event_assesment_form'];
            $assesment_value=$_POST[$id_event_assesment_form] ?? "";
            
            //membuat json status_assesment
            $status_assesment = [
                "status_assesment" => "Valid",
                "komentar" => ""
            ];

            // Konversi ke JSON string
            $status_assesment_json = json_encode($status_assesment);

            //Insert database
            $query_insert_assesment = "INSERT INTO event_assesment (
                id_event_assesment_form, 
                id_event_peserta, 
                assesment_value, 
                status_assesment
            ) VALUES (?, ?, ?, ?)";
            $stmt_insert_assesment = $Conn->prepare($query_insert_assesment);
            $stmt_insert_assesment->bind_param("ssss", $id_event_assesment_form, $id_event_peserta, $assesment_value, $status_assesment_json);
            if ($stmt_insert_assesment->execute()) {
                $assesment_form_success=$assesment_form_success+1;
            }else{
                $assesment_form_success=$assesment_form_success+0;
            }
        }

        //validasi apakah semua proses berhasil
        if($jumlah_assesment_form==$assesment_form_success){
            echo '<div class="alert alert-success" id="NotifikasiTambahPeserta">Success</div>';
        }else{
            echo '
                <div class="alert alert-danger">Tidak semua assesment form terisi dengan benar</div>
            ';
        }
    }else{
        echo '
            <div class="alert alert-danger">Terjadi kesalahan pada saat menyimpan data ke database</div>
        ';
    }
?>