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
            echo '                  ID Fitur Tidak Dapat Ditangkap Oleh Sistem!';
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
?>
            <input type="hidden" class="form-control" name="id_akses_fitur" value="<?php echo $id_akses_fitur; ?>">
            <div class="row mb-3">
                <div class="col-md-12">
                    <label for="nama">Nama Fitur</label>
                    <input type="text" class="form-control" name="nama" value="<?php echo $NamaFitur; ?>">
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-12">
                    <label for="kategori">Kategori Fitur</label>
                    <input type="text" class="form-control" name="kategori" list="ListKategori2" value="<?php echo $KategoriFitur; ?>">
                    <datalist id="ListKategori2">
                        <?php
                            $stmtKategori=$Conn->prepare("SELECT DISTINCT kategori FROM akses_fitur ORDER BY kategori ASC");
                            $stmtKategori->execute();
                            $query=$stmtKategori->get_result();
                            while ($data = mysqli_fetch_array($query)) {
                                $kategori= $data['kategori'];
                                echo '<option value="'.$kategori.'">';
                            }
                        ?>
                    </datalist>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-12">
                    <label for="kode">Kode Fitur</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="kode" id="kodeEdit" value="<?php echo $KodeFitur; ?>">
                        <button type="button" class="btn btn-dark" title="Generate Kode" id="GenerateKodeEdit">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                    
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-12">
                    <label for="keterangan">Keterangan</label>
                    <textarea name="keterangan" id="keterangan" class="form-control"><?php echo $KeteranganFitur; ?></textarea>
                </div>
            </div>
<?php
        }
    }
?>
