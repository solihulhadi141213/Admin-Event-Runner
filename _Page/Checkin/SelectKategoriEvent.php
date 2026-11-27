<?php
    //koneksi dan session
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Belum ada id_event
     if(empty($_POST['id_event'])){
        echo '
           <option value="">Pilih</option>
        ';
        exit;
    }

    $id_event = $_POST['id_event'];

    //Tampilkan event_kategori
    echo '<option value="">Pilih</option>';
    $query_event = mysqli_query($Conn, "SELECT id_event_kategori, kategori FROM event_kategori WHERE id_event='$id_event' ORDER BY kategori ASC");
    while ($data_event = mysqli_fetch_array($query_event)) {
        $id_event_kategori  = $data_event['id_event_kategori'];
        $kategori           = $data_event['kategori'];
        echo '<option value="'.$id_event_kategori.'">'.$kategori.'</option>';
    }
?>