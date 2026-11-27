<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Validasi data id_event_kategori
    if(empty($_POST['id_event_kategori'])){
        echo '
            <div class="alert alert-warning">
                Kategori Event Tidak Boleh Kosong!
            </div>
        ';
        exit;
    }

    // Buat Variabel
    $id_event_kategori = $_POST['id_event_kategori'];
    $UpdateStatus = mysqli_query($Conn, "UPDATE event_bib  SET send_email=0 WHERE id_event_kategori='$id_event_kategori'") or die(mysqli_error($Conn));
    if ($UpdateStatus) {
        echo '<code class="text-success" id="NotifikasiKirimEmailBerhasil">Berhasil</code>';
    } else {
        echo '<code class="text-danger">Terjadi kesalahan pada saat update data</code>';
    }

    
?>