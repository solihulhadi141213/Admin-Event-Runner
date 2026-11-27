<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    if(empty($SessionIdAkses)){
        echo '<div class="row mb-3">';
        echo '  <div class="col-md-12">';
        echo '      <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">';
        echo '          <small class="credit">';
        echo '              <code class="text-dark">';
        echo '                  Sesi Akses Sudah Berakhir, Silahkan Login Uang!';
        echo '              </code>';
        echo '          </small>';
        echo '      </div>';
        echo '  </div>';
        echo '</div>';
    }else{
        if(empty($_POST['kode_transaksi'])){
            echo '<div class="row mb-3">';
            echo '  <div class="col-md-12">';
            echo '      <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">';
            echo '          <small class="credit">';
            echo '              <code class="text-dark">';
            echo '                  ID Transaksi Tidak Boleh Kosong!';
            echo '              </code>';
            echo '          </small>';
            echo '      </div>';
            echo '  </div>';
            echo '</div>';
        }else{
            $kode_transaksi=$_POST['kode_transaksi'];
            //Bersihkan Data
            $kode_transaksi=validateAndSanitizeInput($kode_transaksi);
            //Buka Data
            $id_transaksi_validasi=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'kode_transaksi');
            if(empty($id_transaksi_validasi)){
                echo '<div class="row mb-3">';
                echo '  <div class="col-md-12">';
                echo '      <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">';
                echo '          <small class="credit">';
                echo '              <code class="text-dark">';
                echo '                  Data Yang Anda Pilih Tidak Ditemukan Pada Database!';
                echo '              </code>';
                echo '          </small>';
                echo '      </div>';
                echo '  </div>';
                echo '</div>';
            }
            $id_member=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'id_member');
            $raw_member=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'raw_member');
            $kategori=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'kategori');
            $datetime=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'datetime');
            $jumlah=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'jumlah');
            $status=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'status');
            //Format Tanggal
            $strtotime=strtotime($datetime);
            $TanggalTransaksi=date('d/m/Y H:i', $strtotime);
            //Biaya Pendaftaran
            if(empty($jumlah)){
                $jumlah=0;
            }
            $jumlah_format='Rp ' . number_format($jumlah, 2, ',', '.');
            //Jumlah Riwayat Transaksi
            $RiwayatPembayaran = mysqli_num_rows(mysqli_query($Conn, "SELECT id_transaksi_payment FROM transaksi_payment WHERE kode_transaksi ='$kode_transaksi '"));
            //Buka Raw Member
            $raw_member_arry=json_decode($raw_member, true);
            $NamaDepan=$raw_member_arry['first_name'];
            $NamaBelakang=$raw_member_arry['last_name'];
            $NomorKontak=$raw_member_arry['kontak'];
            $EmailMember=$raw_member_arry['email'];
?>
        <input type="hidden" name="kode_transaksi" value="<?php echo $kode_transaksi; ?>">
        <div class="row mb-3">
            <div class="col col-md-4"><small class="credit">Kode Transaksi</small></div>
            <div class="col col-md-8">
                <small class="credit">
                    <code class="text text-grayish"><?php echo "$kode_transaksi"; ?></code>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small class="credit">ID Member</small></div>
            <div class="col col-md-8">
                <small class="credit">
                    <code class="text text-grayish"><?php echo "$id_member"; ?></code>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small class="credit">Tgl.Transaksi</small></div>
            <div class="col col-md-8">
                <small class="credit">
                    <code class="text text-grayish"><?php echo "$TanggalTransaksi"; ?></code>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small class="credit">Nominal Pembayaran</small></div>
            <div class="col col-md-8">
                <small class="credit">
                    <code class="text text-grayish"><?php echo "$jumlah_format"; ?></code>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small class="credit">Riwayat Pembayaran</small></div>
            <div class="col col-md-8">
                <small class="credit">
                    <?php 
                        if(empty($RiwayatPembayaran)){
                            echo '<code>Tidak Ada</code>';
                        }else{
                            echo '<code class="text text-grayish">'.$RiwayatPembayaran.' Record</code>';
                        }
                    ?>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-4"><small class="credit">Status</small></div>
            <div class="col col-md-8">
                <small class="credit">
                    <?php
                        if($status=="Lunas"){
                            echo '<code class="text-success">Lunas</code>';
                        }else{
                            echo '<code class="text-danger">Pending</code>';
                        }
                    ?>
                </small>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col col-md-12">
                <div class="alert alert-primary alert-dismissible fade show" role="alert">
                    <small class="credit">
                        Dengan menghapus data transaksi ini akan menghapus semua record pembayaran yang sudah terhubung.<br>
                        <b>Apakah anda yakin akan melanjutkan untuk menghapus data ini?</b>
                    </small>
                </div>
            </div>
        </div>
<?php
        }
    }
?>