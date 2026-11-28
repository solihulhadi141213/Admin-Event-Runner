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
                        //Validasi kode tidak boleh lebih dari 20 karakter
                        $JumlahKarakterKode=strlen($_POST['kode']);
                        if($JumlahKarakterKode>20||$JumlahKarakterKode<6){
                            echo '<small class="text-danger">Kode terdiri dari 6-20 karakter</small>';
                        }else{
                            //Validasi kode tidak boleh duplikat
                            $nama=$_POST['nama'];
                            $kategori=$_POST['kategori'];
                            $kode=$_POST['kode'];
                            $keterangan=$_POST['keterangan'];
                            //Membersihkan Variabel
                            $nama=validateAndSanitizeInput($nama);
                            $kategori=validateAndSanitizeInput($kategori);
                            $kode=validateAndSanitizeInput($kode);
                            //Validasi duplikasi kode menggunakan prepared statement
                            $stmtKode=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE kode = ? LIMIT 1");
                            $stmtKode->bind_param("s", $kode);
                            $stmtKode->execute();
                            $ResultKode=$stmtKode->get_result();
                            $ValidasiKodeDuplikat=$ResultKode->num_rows;
                            $stmtKode->close();
                            if(!empty($ValidasiKodeDuplikat)){
                                echo '<small class="text-danger">Kode tersebut sudah terdaftar</small>';
                            }else{
                                //Validasi duplikasi nama menggunakan prepared statement
                                $stmtNama=$Conn->prepare("SELECT id_akses_fitur FROM akses_fitur WHERE nama = ? LIMIT 1");
                                $stmtNama->bind_param("s", $nama);
                                $stmtNama->execute();
                                $ResultNama=$stmtNama->get_result();
                                $ValidasiNamaDuplikat=$ResultNama->num_rows;
                                $stmtNama->close();
                                if(!empty($ValidasiNamaDuplikat)){
                                    echo '<small class="text-danger">Nama Fitur tersebut sudah terdaftar</small>';
                                }else{
                                    //Insert fitur menggunakan prepared statement
                                    $stmtInsert=$Conn->prepare("INSERT INTO akses_fitur (
                                        kategori,
                                        nama,
                                        kode,
                                        keterangan
                                    ) VALUES (?, ?, ?, ?)");
                                    $stmtInsert->bind_param("ssss", $kategori, $nama, $kode, $keterangan);
                                    $Input=$stmtInsert->execute();
                                    $stmtInsert->close();
                                    if($Input){
                                        $kategori_log="Fitur Akses";
                                        $deskripsi_log="Input Fitur Akses";
                                        $InputLog=addLog($Conn,$SessionIdAkses,$now,$kategori_log,$deskripsi_log);
                                        if($InputLog=="Success"){
                                            echo '<small class="text-success" id="NotifikasiTambahAksesFiturBerhasil">Success</small>';
                                        }else{
                                            echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan Log</small>';
                                        }
                                    }else{
                                        echo '<small class="text-danger">Terjadi kesalahan pada saat menyimpan data</small>';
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
