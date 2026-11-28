<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");
    $now=date('Y-m-d H:i:s');

    //Validasi uuid_akses_entitas tidak boleh kosong
    if(empty($_POST['uuid_akses_entitas'])){
        echo '<small class="text-danger">ID Akses Entitias Tidak Boleh Kosong</small>';
    }else{
        //Validasi akses tidak boleh kosong
        if(empty($_POST['akses'])){
            echo '<small class="text-danger">Nama Entitas Akses Tidak Boleh Kosong</small>';
        }else{
            //Validasi keterangan tidak boleh kosong
            if(empty($_POST['keterangan'])){
                echo '<small class="text-danger">Setidaknya anda harus menulis keterangan mengenai entitias yang anda buat</small>';
            }else{
                //Validasi rules tidak boleh kosong
                if(empty($_POST['rules'])){
                    echo '<small class="text-danger">Fitur Entitas Tidak Boleh Kosong</small>';
                }else{
                    //Validasi panjang nama akses maksimal 20 karakter
                    $JumlahKarakterTitle=strlen($_POST['akses']);
                    $JumlahKarakterKeterangan=strlen($_POST['keterangan']);
                    if($JumlahKarakterTitle>20){
                        echo '<small class="text-danger">Nama Entitas Akses Tidak Boleh Lebih Dari 20 Karakter</small>';
                    }else{
                        if($JumlahKarakterKeterangan>200){
                            echo '<small class="text-danger">Keterangan Entitas Akses Tidak Boleh Lebih Dari 200 Karakter</small>';
                        }else{
                            $uuid_akses_entitas=$_POST['uuid_akses_entitas'];
                            $akses=$_POST['akses'];
                            $keterangan=$_POST['keterangan'];
                            $standar_fitur=$_POST['rules'];
                            //Bersihkan Variabel
                            $uuid_akses_entitas=validateAndSanitizeInput($uuid_akses_entitas);
                            $akses=validateAndSanitizeInput($akses);
                            $keterangan=validateAndSanitizeInput($keterangan);
                            $jumlah_standar_fitur=count($standar_fitur);
                            if(empty($jumlah_standar_fitur)){
                                echo '<small class="text-danger">Ijin Akses Entitas Tidak Boleh Kosong</small>';
                            }else{
                                //Simpan Ke database akses_entitas menggunakan prepared statement
                                $stmtUpdate=$Conn->prepare("UPDATE akses_entitas SET 
                                    akses = ?,
                                    keterangan = ?
                                WHERE uuid_akses_entitas = ?");
                                $stmtUpdate->bind_param("sss", $akses, $keterangan, $uuid_akses_entitas);
                                $UpdateEntitias = $stmtUpdate->execute();
                                $stmtUpdate->close();
                                if($UpdateEntitias){
                                    //Hapus Semua referensi menggunakan prepared statement
                                    $stmtDelete=$Conn->prepare("DELETE FROM akses_referensi WHERE uuid_akses_entitas = ?");
                                    $stmtDelete->bind_param("s", $uuid_akses_entitas);
                                    $HapusReferensi = $stmtDelete->execute();
                                    $stmtDelete->close();
                                    if($HapusReferensi){
                                        //Input ke akses_referensi menggunakan prepared statement
                                        $JumlahYangBerhasil =0;
                                        foreach($standar_fitur as $id_akses_fitur) {
                                            $stmtRef=$Conn->prepare("INSERT INTO akses_referensi (
                                                uuid_akses_entitas,
                                                id_akses_fitur
                                            ) VALUES (?, ?)");
                                            $stmtRef->bind_param("ss", $uuid_akses_entitas, $id_akses_fitur);
                                            $Input2=$stmtRef->execute();
                                            $stmtRef->close();
                                            if($Input2){
                                                $JumlahYangBerhasil=$JumlahYangBerhasil+1;
                                            }
                                        }
                                        if($JumlahYangBerhasil==$jumlah_standar_fitur){
                                            $kategori_log="Entitas Akses";
                                            $deskripsi_log="Edit Entitas Akses";
                                            $InputLog=addLog($Conn,$SessionIdAkses,$now,$kategori_log,$deskripsi_log);
                                            if($InputLog=="Success"){
                                                echo '<small class="text-success" id="NotifikasiEditAksesEntitasBerhasil">Success</small>';
                                            }else{
                                                echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan Log</small>';
                                            }
                                        }else{
                                            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data referensi</small>';
                                        }
                                    }else{
                                        echo '<small class="text-danger">Terjadi kesalahan pada saat menghapus data referensi entitias</small>';
                                    }
                                }else{
                                    echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data entitias</small>';
                                }
                            }
                        }
                    }
                }
            }
        }
    }
?>
