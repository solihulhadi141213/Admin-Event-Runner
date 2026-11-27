<?php
    header('Content-Type: application/json');

    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Validasi data id_event_kategori
    if(empty($_POST['id_event_kategori'])){
        $response = [
            'status' => 'failed',
            'message' => 'ID Kategori Event Tidak Ditemukan'
        ];
        echo json_encode($response);
        exit;
    }

    // Buat Variabel
    $id_event_kategori = $_POST['id_event_kategori'];

    //Uraikan
    $jumlah_total   = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta FROM event_peserta WHERE id_event_kategori='$id_event_kategori'"));
    $email_terkirim = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_bib FROM event_bib WHERE id_event_kategori='$id_event_kategori' AND send_email=1"));
    $email_kosong   = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta FROM event_peserta WHERE id_event_kategori='$id_event_kategori' AND email=''"));

    $bib_kosong=0;
    $query = mysqli_query($Conn, "SELECT id_event_peserta FROM event_peserta WHERE id_event_kategori='$id_event_kategori'");
    while ($data = mysqli_fetch_array($query)) {
        $id_event_peserta= $data['id_event_peserta'];

        //Buka Data bib dari tabel event_bib
        $bib = GetDetailData($Conn,'event_bib','id_event_peserta',$id_event_peserta,'bib');
        if(empty($bib)){
            $bib_kosong=$bib_kosong+1;
        }
    }
    if($email_terkirim==$jumlah_total){
        $message="Selesai";
    }else{
        $message="Lanjutkan";
    }

    //Kirimkan Data
    $response = [
        'status' => 'success',
        'total_data' => $jumlah_total,
        'email_terkirim' => $email_terkirim,
        'email_kosong' => $email_kosong,
        'bib_kosong' => $bib_kosong,
        'message' => $message
    ];
    echo json_encode($response);

?>