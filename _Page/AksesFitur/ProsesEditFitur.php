<?php
    //Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    //Time Zone
    date_default_timezone_set('Asia/Jakarta');
    //Time Now Tmp
    $now=date('Y-m-d H:i:s');
    if(empty($SessionIdAkses)){
        echo '<small class="text-danger">Sesi Akses Sudah Berakhir, Silahkan Login Ulang!</small>';
    }else{
        //Validasi nama tidak boleh kosong
        if(empty($_POST['nama'])){
            echo '<small class="text-danger">Nama fitur tidak boleh kosong</small>';
        }else{
            //Validasi kategori tidak boleh kosong
            if(empty($_POST['kategori'])){
                echo '<small class="text-danger">Kategori tidak boleh kosong</small>';
            }else{
                //Validasi kode tidak boleh kosong
                if(empty($_POST['kode'])){
                    echo '<small class="text-danger">Kode tidak boleh kosong</small>';
                }else{
                    //Validasi keterangan tidak boleh kosong
                    if(empty($_POST['keterangan'])){
                        echo '<small class="text-danger">Setidaknya anda harus memberikan keterangan untuk fitur tersebut</small>';
                    }else{
                        //Validasi id_akses_fitur tidak boleh kosong
                        if(empty($_POST['id_akses_fitur'])){
                            echo '<small class="text-danger">ID Fitur Tidak Boleh Kosong</small>';
                        }else{
                            //Validasi kode tidak boleh lebih dari 20 karakter
                            $JumlahKarakterKode=strlen($_POST['kode']);
                            if($JumlahKarakterKode>20||$JumlahKarakterKode<6){
                                echo '<small class="text-danger">Kode terdiri dari 6-20 karakter</small>';
                            }else{
                                //Validasi kode tidak boleh duplikat
                                $id_akses_fitur=$_POST['id_akses_fitur'];
                                $id_akses_fitur=validateAndSanitizeInput($id_akses_fitur);
                                $nama=$_POST['nama'];
                                $kategori=$_POST['kategori'];
                                $kode=$_POST['kode'];
                                $keterangan=$_POST['keterangan'];
                                //Buka Data Lama
                                $NamaFitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'nama');
                                $KodeFitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'kode');
                                if($nama==$NamaFitur){
                                    $ValidasiNamaDuplikat=0;
                                }else{
                                    //Validasi duplikasi nama menggunakan prepared statement
                                    $stmtNama=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE nama = ? AND id_akses_fitur != ? LIMIT 1");
                                    $stmtNama->bind_param("ss", $nama, $id_akses_fitur);
                                    $stmtNama->execute();
                                    $ResultNama=$stmtNama->get_result();
                                    $ValidasiNamaDuplikat=$ResultNama->num_rows;
                                    $stmtNama->close();
                                }
                                if($kode==$KodeFitur){
                                    $ValidasiKodeDuplikat=0;
                                }else{
                                    //Validasi duplikasi kode menggunakan prepared statement
                                    $stmtKode=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE kode = ? AND id_akses_fitur != ? LIMIT 1");
                                    $stmtKode->bind_param("ss", $kode, $id_akses_fitur);
                                    $stmtKode->execute();
                                    $ResultKode=$stmtKode->get_result();
                                    $ValidasiKodeDuplikat=$ResultKode->num_rows;
                                    $stmtKode->close();
                                }
                                if(!empty($ValidasiKodeDuplikat)){
                                    echo '<small class="text-danger">Kode tersebut sudah terdaftar</small>';
                                }else{
                                    if(!empty($ValidasiNamaDuplikat)){
                                        echo '<small class="text-danger">Nama Fitur tersebut sudah terdaftar</small>';
                                    }else{
                                        //Update fitur menggunakan prepared statement
                                        $stmtUpdate=$Conn->prepare("UPDATE akses_fitur SET 
                                            kategori = ?,
                                            nama = ?,
                                            kode = ?,
                                            keterangan = ?
                                        WHERE id_akses_fitur = ?");
                                        $stmtUpdate->bind_param("sssss", $kategori, $nama, $kode, $keterangan, $id_akses_fitur);
                                        $UpdateFiturAkses = $stmtUpdate->execute();
                                        $stmtUpdate->close();
                                        if($UpdateFiturAkses){
                                            //Hitung jumlah pengguna yang terkait fitur ini
                                            $stmtJmlPengguna=$Conn->prepare("SELECT id_akses FROM akses_ijin WHERE id_akses_fitur = ?");
                                            $stmtJmlPengguna->bind_param("s", $id_akses_fitur);
                                            $stmtJmlPengguna->execute();
                                            $ResultJmlPengguna=$stmtJmlPengguna->get_result();
                                            $JumlahPengguna=$ResultJmlPengguna->num_rows;
                                            $stmtJmlPengguna->close();
                                            if(!empty($JumlahPengguna)){
                                                //Update akses ijin menggunakan prepared statement
                                                $stmtUpdateIjin=$Conn->prepare("UPDATE akses_ijin SET 
                                                    kode = ?,
                                                    nama = ?,
                                                    kategori = ?
                                                WHERE id_akses_fitur = ?");
                                                $stmtUpdateIjin->bind_param("ssss", $kode, $nama, $kategori, $id_akses_fitur);
                                                $UpdateAksesIjin = $stmtUpdateIjin->execute();
                                                $stmtUpdateIjin->close();
                                                if($UpdateAksesIjin){
                                                    $ValidasiProsesUpdateAksesIjin="Valid";
                                                }else{
                                                    $ValidasiProsesUpdateAksesIjin="Terjadi kesalahan pada saat update Akses ijin";
                                                }
                                            }else{
                                                $ValidasiProsesUpdateAksesIjin="Valid";
                                            }
                                            if($ValidasiProsesUpdateAksesIjin=="Valid"){
                                                $kategori_log="Fitur Akses";
                                                $deskripsi_log="Edit Fitur Akses";
                                                $InputLog=addLog($Conn,$SessionIdAkses,$now,$kategori_log,$deskripsi_log);
                                                if($InputLog=="Success"){
                                                    echo '<small class="text-success" id="NotifikasiEditFiturBerhasil">Success</small>';
                                                }else{
                                                    echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan Log</small>';
                                                }
                                            }else{
                                                echo '<small class="text-danger">'.$ValidasiProsesUpdateAksesIjin.'</small>';
                                            }
                                        }else{
                                            echo '<small class="text-danger">Terjadi kesalahan pada saat update fitur</small>';
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
?>
