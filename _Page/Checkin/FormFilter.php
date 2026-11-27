<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    if(empty($_POST['KeywordBy'])){
        echo '<input type="text" name="keyword" id="keyword" class="form-control">';
    }else{
        $keyword_by = $_POST['KeywordBy'];
        if($keyword_by=="datetime_scan"){
            echo '<input type="date" name="keyword" id="keyword" class="form-control">';
        }else{
            if($keyword_by=="status"){
                echo '<select name="keyword" id="keyword" class="form-control">';
                echo '  <option value="">Pilih</option>';
                $query_status = mysqli_query($Conn, "SELECT DISTINCT status FROM event_peserta ORDER BY status ASC");
                while ($data_status = mysqli_fetch_array($query_status)) {
                    $status  = $data_status['status'];
                    echo '<option value="'.$status.'">'.$status.'</option>';
                }
                echo '</select>';
            }else{
                echo '<input type="text" name="keyword" id="keyword" class="form-control">';
            }
        }
    }
?>