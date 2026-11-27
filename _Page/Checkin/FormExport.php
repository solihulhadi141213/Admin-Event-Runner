<?php
    //koneksi dan session
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Inisialisasi Variabel
    $nama_event = "-";
    $kategori   = "-";

    //Validasi id_event
    if(empty($_POST['id_event'])){
        echo '
            <div class="alert alert-danger">
                <small>Pilih Event Terlebih Dulu Pada Tombol Filter Di Bagian Atas Konten Ini!</small>
            </div>
        ';
        echo '<script>$("#ButtonExport").prop("disabled", true);</script>';
        exit;
    }

    //Validasi id_event_kategorii
    if(empty($_POST['id_event_kategori'])){
        echo '
             <div class="alert alert-danger">
                <small>Pilih Kategori Event Terlebih Dulu Pada Tombol Filter Di Bagian Atas Konten Ini!</small>
            </div>
        ';
        echo '<script>$("#ButtonExport").prop("disabled", true);</script>';
        exit;
    }

    //Buat Variabelnya
    $id_event           = $_POST['id_event'];
    $id_event_kategori = $_POST['id_event_kategori'];

    //Hitung Jumlah Data
    $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta  FROM event_peserta WHERE id_event_kategori='$id_event_kategori'"));

    if(empty($jml_data)){
        echo '
             <div class="alert alert-danger">
                <small>Tidak Ada Data Yang Ditemukan! Pilih Event atau Kategori Lain!</small>
            </div>
        ';
        echo '<script>$("#ButtonExport").prop("disabled", true);</script>';
        exit;
    }
     echo '
        <input type="hidden" name="id_event" value="'.$id_event.'">
        <input type="hidden" name="id_event_kategori" value="'.$id_event_kategori.'">
        <div class="alert alert-warning">
            <small>Terdapat <b>'.$jml_data.'</b> record data yang ditemukan. Semakin besar data maka sistem membutuhkan waktu lebih lama!</small>
        </div>
    ';
    echo '<script>$("#ButtonExport").prop("disabled", false);</script>';
?>