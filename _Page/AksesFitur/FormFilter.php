<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    if(empty($_POST['KeywordBy'])){
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }else{
        $KeywordBy=$_POST['KeywordBy'];
        if($KeywordBy=="kategori"){
            echo '<select name="keyword" id="keyword" class="form-control">';
            echo '  <option value="">Pilih</option>';
            $stmtKategori=$Conn->prepare("SELECT DISTINCT kategori FROM akses_fitur ORDER BY kategori ASC");
            $stmtKategori->execute();
            $ResultKategori=$stmtKategori->get_result();
            while ($data = mysqli_fetch_array($ResultKategori)) {
                $kategori= $data['kategori'];
                //Hitung Jumlah Data 
                $stmtJml=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE kategori = ?");
                $stmtJml->bind_param("s", $kategori);
                $stmtJml->execute();
                $ResultJml=$stmtJml->get_result();
                $jumlah_data=$ResultJml->num_rows;
                $stmtJml->close();
                echo '<option value="'.$kategori.'">'.$kategori.' ('.$jumlah_data.')</option>';
            }
            $stmtKategori->close();
            echo '</select>';
        }else{
            echo '<input type="text" name="keyword" id="keyword" class="form-control">';
        }
    }
?>
