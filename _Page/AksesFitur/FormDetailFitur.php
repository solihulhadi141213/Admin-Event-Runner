<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    if(empty($SessionIdAkses)){
        echo '<div class="row mb-3">';
        echo '  <div class="col-md-12">';
        echo '      <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">';
        echo '          <small class="credit text-muted">';
        echo '                  Sesi Akses Sudah Berakhir, Silahkan Login Ulang!';
        echo '              </small>';
        echo '      </div>';
        echo '  </div>';
        echo '</div>';
    }else{
        if(empty($_POST['id_akses_fitur'])){
            echo '<div class="row mb-3">';
            echo '  <div class="col-md-12">';
            echo '      <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">';
            echo '          <small class="credit">';
            echo '              <small class="text-muted">';
            echo '                  ID Fitur Tidak Bisa Ditangkap Oleh Sistem!';
            echo '              </small>';
            echo '          </small>';
            echo '      </div>';
            echo '  </div>';
            echo '</div>';
        }else{
            $id_akses_fitur=$_POST['id_akses_fitur'];
            $NamaFitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'nama');
            $KategoriFitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'kategori');
            $KodeFitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'kode');
            $KeteranganFitur=GetDetailData($Conn,'akses_fitur','id_akses_fitur',$id_akses_fitur,'keterangan');
            //Hitung Jumlah Pengguna menggunakan prepared statement
            $stmtJmlPengguna=$Conn->prepare("SELECT id_akses FROM akses_ijin WHERE id_akses_fitur = ?");
            $stmtJmlPengguna->bind_param("s", $id_akses_fitur);
            $stmtJmlPengguna->execute();
            $ResultJmlPengguna=$stmtJmlPengguna->get_result();
            $JumlahPengguna=$ResultJmlPengguna->num_rows;
            $stmtJmlPengguna->close();
?>
        <div class="row mb-3">
            <div class="col col-md-4"><small>Nama Fitur</small></div>
            <div class="col col-md-8">
                <small>
                    <small class="text-muted"><?php echo $NamaFitur; ?></small>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small>Kategori</small></div>
            <div class="col col-md-8">
                <small>
                    <small class="text-muted"><?php echo $KategoriFitur; ?></small>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small>Kode</small></div>
            <div class="col col-md-8">
                <small>
                    <small class="text-muted"><?php echo $KodeFitur; ?></small>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small>Keterangan</small></div>
            <div class="col col-md-8">
                <small>
                    <small class="text-muted"><?php echo $KeteranganFitur; ?></small>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small>User/Pengguna</small></div>
            <div class="col col-md-8">
                <small>
                    <small class="text-muted"><?php echo "$JumlahPengguna Orang"; ?></small>
                </small>
            </div>
        </div>
<?php
        }
    }
?>
