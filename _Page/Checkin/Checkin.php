<?php
    //Cek Aksesibilitas ke halaman ini
    $IjinAksesSaya=IjinAksesSaya($Conn,$SessionIdAkses,'tB2V5bZocDyWtxhbSmo');
    if($IjinAksesSaya!=="Ada"){
        include "_Page/Error/NoAccess.php";
    }else{
       if(empty($_GET['Sub'])){
            include "_Page/Checkin/CheckinHome.php";
        }else{
            $Sub=$_GET['Sub'];
            if($Sub=="DetailEvent"){
                include "_Page/Event/DetailEvent.php";
            }else{
                if($Sub=="DetailPeserta"){
                    include "_Page/Event/DetailPeserta.php";
                }else{
                    
                }
            }
        }
    }
?>