<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    //Time Zone
    date_default_timezone_set('Asia/Jakarta');
    $now=date('Y-m-d H:i:s');
    //Validasi Akses Masih Berlaku
    if(empty($SessionIdAkses)){
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
    }else{
        if(empty($_POST['id_akses_fitur'])){
            echo '<small class="text-danger">ID Akses fitur tidak dapat ditangkap oleh sistem</small>';
        }else{
            $id_akses_fitur=$_POST['id_akses_fitur'];
            $id_akses_fitur=validateAndSanitizeInput($id_akses_fitur);
            $kode_fitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'kode');
            //Proses hapus data akses_fitur menggunakan prepared statement
            $stmtHapus=$Conn->prepare("DELETE FROM akses_fitur WHERE id_akses_fitur = ?");
            $stmtHapus->bind_param("s", $id_akses_fitur);
            $HapusAksesFitur = $stmtHapus->execute();
            $stmtHapus->close();
            if ($HapusAksesFitur) {
                //Hapus akses ijin menggunakan prepared statement
                $stmtHapusIjin=$Conn->prepare("DELETE FROM akses_ijin WHERE id_akses_fitur = ?");
                $stmtHapusIjin->bind_param("s", $id_akses_fitur);
                $HapusAksesIjin = $stmtHapusIjin->execute();
                $stmtHapusIjin->close();
                if($HapusAksesIjin){
                    //Hapus akses referensi menggunakan prepared statement
                    $stmtHapusRef=$Conn->prepare("DELETE FROM akses_referensi WHERE id_akses_fitur = ?");
                    $stmtHapusRef->bind_param("s", $id_akses_fitur);
                    $HapusAksesReferensi = $stmtHapusRef->execute();
                    $stmtHapusRef->close();
                    if($HapusAksesReferensi){
                        $kategori_log="Fitur Akses";
                        $deskripsi_log="Hapus Fitur Akses";
                        $InputLog=addLog($Conn,$SessionIdAkses,$now,$kategori_log,$deskripsi_log);
                        if($InputLog=="Success"){
                            echo '<small class="text-success" id="NotifikasiHapusFiturBerhasil">Success</small>';
                        }else{
                            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan Log</small>';
                        }
                    }else{
                        echo '<small class="text-danger">Hapus Data Akses Referensi Gagal</small>';
                    }
                    
                }else{
                    echo '<small class="text-danger">Hapus Data Ijin Akses Gagal</small>';
                }
            }else{
                echo '<small class="text-danger">Hapus Data Gagal</small>';
            }
        }
    }
?>
