<?php
    if(empty($_GET['id1'])){
        echo '
            <section class="section dashboard">
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            ID Event Tidak Boleh Kosong
                        </div>
                    </div>
                </div>
            </section>
        ';
        exit;
    }
    if(empty($_GET['id2'])){
        echo '
            <section class="section dashboard">
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            ID Member Tidak Boleh Kosong
                        </div>
                    </div>
                </div>
            </section>
        ';
        exit;
    }
    $id_event=validateAndSanitizeInput($_GET['id1']);
    $id_member=validateAndSanitizeInput($_GET['id2']);
    
    //Buka Informasi member
    $Qry = $Conn->prepare("SELECT * FROM member WHERE id_member = ?");
    $Qry->bind_param("s", $id_member);
    if (!$Qry->execute()) {
        $error=$Conn->error;
        echo '
            <div class="alert alert-danger">
                <small>Terjadi kesalahan pada saat membuka data dari database!<br>Keterangan : '.$error.'</small>
            </div>
        ';
        exit;
    }
    $Result = $Qry->get_result();
    $Data = $Result->fetch_assoc();
    $Qry->close();

    //Buat Variabel
    $nama       = $Data['nama'];
    $kontak     = $Data['kontak'];
    $email      = $Data['email'];

    //Buka Nama Event
    $nama_event=GetDetailData($Conn,'event','id_event',$id_event,'nama_event');
    $keterangan=GetDetailData($Conn,'event','id_event',$id_event,'keterangan');
    $tanggal_mulai=GetDetailData($Conn,'event','id_event',$id_event,'tanggal_mulai');
    $tanggal_selesai=GetDetailData($Conn,'event','id_event',$id_event,'tanggal_selesai');
    $mulai_pendaftaran=GetDetailData($Conn,'event','id_event',$id_event,'mulai_pendaftaran');
    $selesai_pendaftaran=GetDetailData($Conn,'event','id_event',$id_event,'selesai_pendaftaran');

    //Apakah peserta sudah punya transaksi
    $JumlahRiwayatTransaksi = mysqli_num_rows(mysqli_query($Conn, "SELECT kode_transaksi FROM event_peserta WHERE id_event='$id_event' AND id_member='$id_member' AND kode_transaksi!=''"));

    //Jumlah Assesment
    $jumlah_assesment = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_assesment_form FROM event_assesment_form WHERE id_event='$id_event'"));

    //Cari distinct kode_transaksi
    $QryKodeTransaksi = $Conn->prepare("SELECT DISTINCT kode_transaksi FROM event_peserta WHERE id_event = ? AND id_member = ?");
    $QryKodeTransaksi->bind_param("ss", $id_event, $id_member);
    if (!$QryKodeTransaksi->execute()) {
        $kode_transaksi_distinct="";
    }else{
        $ResultKodeTransaksi = $QryKodeTransaksi->get_result();
        $DataKodeTransaksi = $ResultKodeTransaksi->fetch_assoc();
        $kode_transaksi_distinct= $DataKodeTransaksi['kode_transaksi'];
    }
    $QryKodeTransaksi->close();

?>
<section class="section dashboard">
    <div class="row">
        <div class="col-md-12">
            <?php
                echo '
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <small>Berikut ini adalah halaman detail peserta yang menampilkan semua informasi detail pendaftaran peserta.</small>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                ';
            ?>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-md-10 mb-2">
                            <b class="card-title">
                                <i class="bi bi-info-circle"></i> Detail Peserta Event
                            </b>
                        </div>
                        <div class="col col-md-2 mb-2">
                            <a href="index.php?Page=Event&Sub=DetailEvent&id=<?php echo $id_event; ?>" class="btn btn-md btn-dark btn-block btn-rounded">
                                <i class="bi bi-arrow-left-circle"></i> Kembali
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">   
                    <?php
                        if(empty($JumlahRiwayatTransaksi)){
                            echo '
                                <div class="row mb-2">
                                    <div class="col-12">
                                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                                            <small>
                                                Data Pendaftaran Peserta Ini Membutuhkan Peninjauan! Lakukan Tahapan 
                                                <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalInfoPeninjauan">Berikut Ini</a>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            ';
                        }
                    ?>
                    <div class="row mb-2">
                        <div class="col-4"><small>Nama Event</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-7"><small class="text text-grayish"><?php echo "$nama_event"; ?></small></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4"><small>Pelaksanaan</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-7"><?php echo '<small class="text text-grayish">'.date('d F Y H:i', strtotime($tanggal_mulai)).' s/d '.date('d F Y H:i', strtotime($tanggal_selesai)).'</small>'; ?></div>
                    </div>
                    <div class="row mb-2 border-1 border-bottom">
                        <div class="col-12 mb-3"></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4"><small>Nama Member</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-7"><small class="text text-grayish"><?php echo "$nama"; ?></small></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4"><small>Kontak Member</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-7"><small class="text text-grayish"><?php echo "$kontak"; ?></small></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-4"><small>Email member</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-7"><small class="text text-grayish"><?php echo "$email"; ?></small></div>
                    </div> 
                    <div class="row mb-2">
                        <div class="col-4"><small>Kode Transaksi</small></div>
                        <div class="col-1"><small>:</small></div>
                        <div class="col-7">
                            <small class="text text-grayish">
                                <?php 
                                    if(empty($kode_transaksi_distinct)){
                                        echo '-';
                                    }else{
                                        echo "$kode_transaksi_distinct"; 
                                    }
                                ?>
                            </small>
                        </div>
                    </div> 
                    <div class="row mb-2 border-1 border-bottom">
                        <div class="col-12 mb-3"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12 mb-3">
                            <div class="table table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th valign="middle" rowspan="2">No</th>
                                            <th valign="middle" rowspan="2">Tgl/Jam</th>
                                            <th valign="middle" rowspan="2">Nama/Email</th>
                                            <th valign="middle" colspan="<?php echo $jumlah_assesment; ?>" class="text-center">Assesment</th>
                                            <th valign="middle" rowspan="2">Kategori</th>
                                            <th valign="middle" rowspan="2">Biaya</th>
                                            <th valign="middle" rowspan="2">Status</th>
                                        </tr>
                                        <tr>
                                            <?php
                                                $query_assesment = mysqli_query($Conn, "SELECT*FROM event_assesment_form WHERE id_event='$id_event'");
                                                while ($data_assesment = mysqli_fetch_array($query_assesment)) {
                                                    $id_event_assesment_form = $data_assesment['id_event_assesment_form'];
                                                    $form_name = $data_assesment['form_name'];
                                                    echo '<th>'.$form_name.'</th>';
                                                }
                                            ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                            //Menampilkan daftar peserta
                                            $no=1;
                                            $subtotal=0;
                                            $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE id_event='$id_event' AND id_member='$id_member'");
                                            while ($data = mysqli_fetch_array($query)) {
                                                $id_event_peserta = $data['id_event_peserta'];
                                                $id_event_kategori= $data['id_event_kategori'];
                                                $kode_transaksi= $data['kode_transaksi'];
                                                $nama= $data['nama'];
                                                $email= $data['email'];
                                                $biaya_pendaftaran= $data['biaya_pendaftaran'];
                                                $datetime= $data['datetime'];
                                                $status= $data['status'];

                                                //Buka Kategori event
                                                $kategori=GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'kategori');
                                                //format biaya pendaftaran
                                                $biaya_pendaftaran_format='Rp ' . number_format($biaya_pendaftaran, 0, ',', '.');
                                               
                                                //Routing status label
                                                if(empty($data['kode_transaksi'])){
                                                    $LabelStatus='<code class="text-danger">Pending</code>';
                                                }else{
                                                    $kode_transaksi=$data['kode_transaksi'];
                                                    $status=GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'status');

                                                    if($status=="Lunas"){
                                                        $LabelStatus='<code class="text-success">Lunas</code>';
                                                    }else{
                                                        $LabelStatus='<code class="text-danger">Pending</code>';
                                                    }
                                                }
                                                //Hitung subtotal
                                                $subtotal=$subtotal+$biaya_pendaftaran;
                                                echo '<tr>';
                                                echo '  <td><small>'.$no.'</small></td>';
                                                echo '  
                                                        <td>
                                                            <small>
                                                                '.date('d/m/Y',strtotime($datetime)).'<br>
                                                                <code class="text-dark">'.date('H:i T',strtotime($datetime)).'</code>
                                                            </small>
                                                        </td>
                                                ';
                                                echo '
                                                        <td>
                                                            <small>'.$nama.'<br><code class="text-dark">'.$email.'</code></small>
                                                        </td>
                                                ';
                                                if(empty($jumlah_assesment)){
                                                    echo '
                                                        <td>-</td>
                                                    ';
                                                }else{
                                                    //Buka Assesment peserta
                                                    $query_assesment = mysqli_query($Conn, "SELECT*FROM event_assesment_form WHERE id_event='$id_event'");
                                                    while ($data_assesment = mysqli_fetch_array($query_assesment)) {
                                                        $id_event_assesment_form = $data_assesment['id_event_assesment_form'];
                                                        //Buka Value Asselemnt
                                                        $QryAssesmentValue = mysqli_query($Conn,"SELECT assesment_value FROM event_assesment WHERE id_event_peserta='$id_event_peserta' AND id_event_assesment_form='$id_event_assesment_form'")or die(mysqli_error($Conn));
                                                        $DataPaymentsetting = mysqli_fetch_array($QryAssesmentValue);
                                                        $assesment_value= $DataPaymentsetting['assesment_value'] ?? "-";
                                                        echo '<td><small>'.$assesment_value.'</small></td>';
                                                    }
                                                }
                                                echo '';
                                                echo '  <td><small>'.$kategori.'</small></td>';
                                                echo '  <td><small>'.$biaya_pendaftaran_format.'</small></td>';
                                                echo '  <td><small>'.$LabelStatus.'</small></td>';
                                                echo '</tr>';
                                                 $no++;
                                            }

                                            //Format subtotal
                                            $subtotal_format='Rp ' . number_format($subtotal, 0, ',', '.');

                                            $colspan=4+$jumlah_assesment;
                                            echo '
                                                <tr>
                                                    <td colspan="'.$colspan.'" class="">Subtotal</td>
                                                    <td><span class="text text-decoration-underline">'.$subtotal_format.'</span></td>
                                                    <td></td>
                                                </tr>
                                            ';
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div> 
                    <?php
                        if(empty($kode_transaksi)){
                            echo '
                                <div class="row">
                                    <div class="col-12 text-center">
                                        <button type="button" class="btn btn-md btn-success btn-rounded" data-bs-toggle="modal" data-bs-target="#ModalTambahTransaksiEvent" data-id1="'.$id_event.'" data-id2="'.$id_member.'">
                                            Lanjutkan Pembayaran <i class="bi bi-arrow-right-circle"></i>
                                        </button>
                                    </div>
                                </div>
                            ';
                        }
                    ?>
                </div>
            </div>
            <?php
                if(!empty($kode_transaksi)){
                    //Jika Sudah ADa Kode Transaksi
                    $Qry_transaksi = $Conn->prepare("SELECT * FROM transaksi WHERE kode_transaksi = ?");
                    $Qry_transaksi->bind_param("s", $kode_transaksi);
                    if (!$Qry_transaksi->execute()) {
                        $error=$Conn->error;
                        echo '
                            <div class="alert alert-danger">
                                <small>Terjadi kesalahan pada saat membuka data dari database!<br>Keterangan : '.$error.'</small>
                            </div>
                        ';
                    }else{
                        $ResultTransaksi = $Qry_transaksi->get_result();
                        $DataTransaksi = $ResultTransaksi->fetch_assoc();
                        $Qry_transaksi->close();

                        //Buat Variabel
                        $datetime           = $DataTransaksi['datetime'];
                        $tagihan            = $DataTransaksi['tagihan'];
                        $ppn_pph            = $DataTransaksi['ppn_pph'];
                        $biaya_layanan      = $DataTransaksi['biaya_layanan'];
                        $biaya_lainnya      = $DataTransaksi['biaya_lainnya'];
                        $potongan_lainnya   = $DataTransaksi['potongan_lainnya'];
                        $jumlah             = $DataTransaksi['jumlah'];
                        $pengiriman         = $DataTransaksi['pengiriman'];
                        $status             = $DataTransaksi['status'];

                        //Menghitung Biaya Lain-lain
                        $biaya_lain_lain=0;
                        if(!empty($biaya_lainnya)){
                            $biaya_lainnya_arry=json_decode($biaya_lainnya, true);
                            if(!empty(count($biaya_lainnya_arry))){
                                foreach ($biaya_lainnya_arry as $biaya_lainnya_list) {
                                    $nominal_biaya=$biaya_lainnya_list['nominal_biaya'];
                                    $biaya_lain_lain=$biaya_lain_lain+$nominal_biaya;
                                }
                            }
                        }

                        //Menghitung Potongan Lain-lain
                        $potongan_lain_lain=0;
                        if(!empty($potongan_lainnya)){
                            $potongan_lainnya_arry=json_decode($potongan_lainnya, true);
                            if(!empty(count($potongan_lainnya_arry))){
                                foreach ($potongan_lainnya_arry as $potongan_lainnya_list) {
                                    $nominal_potongan=$potongan_lainnya_list['nominal_potongan'];
                                    $potongan_lain_lain=$potongan_lain_lain+$nominal_potongan;
                                }
                            }
                        }

                        //Menampilkan Uraian Transaksi
                        if(empty($jumlah)){
                            $jumlah=0;
                        }
                        if(empty($ppn_pph)){
                            $ppn_pph=0;
                        }
                        if(empty($biaya_layanan)){
                            $biaya_layanan=0;
                        }
                        if(empty($potongan_lain_lain)){
                            $potongan_lain_lain=0;
                        }
                        if(empty($biaya_lain_lain)){
                            $biaya_lain_lain=0;
                        }
                        if(empty($tagihan)){
                            $tagihan=0;
                        }
                        $jumlah_format='Rp ' . number_format($jumlah, 0, ',', '.');
                        $ppn_pph_format='Rp ' . number_format($ppn_pph, 0, ',', '.');
                        $biaya_layanan_format='Rp ' . number_format($biaya_layanan, 0, ',', '.');
                        $biaya_lain_lain_format='Rp ' . number_format($biaya_lain_lain, 0, ',', '.');
                        $potongan_lain_lain_format='Rp ' . number_format($potongan_lain_lain, 0, ',', '.');
                        $tagihan_format='Rp ' . number_format($tagihan, 0, ',', '.');
                        //Hitung Jumlah Data Pembayaran
                        $LogPembayaran = mysqli_num_rows(mysqli_query($Conn, "SELECT id_transaksi_payment FROM transaksi_payment WHERE kode_transaksi='$kode_transaksi'"));
                        //Sensor Kode Transaksi
                        $last_three_kode = substr($kode_transaksi, -6);
                        $masked_kode_transaksi = '****' . $last_three_kode;

                        //Routing Status Transaksi
                         if($status=="Pending"){
                            $label_status='<span class="badge rounded-pill bg-danger"><i class="bi bi-clock"></i> Pending</span>';
                        }else{
                            $label_status='<span class="badge rounded-pill bg-success"><i class="bi bi-check-circle"></i> Lunas</span>';
                        }

                        //Menampilkan Detail Transaksi
                        echo '<div class="card">';
                        echo '  
                                <div class="card-header">
                                    <div class="row">
                                        <div class="col-10 mb-2">
                                            <b class="card-title"><i class="bi bi-bank"></i> Detail Transaksi</b>
                                        </div>
                                        <div class="col-2 mb-2 text-end">
                                            <button type="button" data-bs-toggle="dropdown" aria-expanded="false" class="btn btn-sm btn-outline-info btn-rounded btn-floating">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" style="">
                                                <li class="dropdown-header text-start">
                                                    <h6>Option</h6>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalDetailTransaksi" data-id="'.$kode_transaksi.'">
                                                        <i class="bi bi-info-circle"></i> Detail Transaksi
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalEditTransaksi" data-id="'.$kode_transaksi.'">
                                                        <i class="bi bi-pencil"></i> Ubah/Edit
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalHapusTransaksi" data-id="'.$kode_transaksi.'">
                                                        <i class="bi bi-trash"></i> Hapus
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalLogPembayaran" data-id="'.$kode_transaksi.'">
                                                        <i class="bi bi-clock-history"></i> Log Pembayaran
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalUpdatePesertaManual" data-id="'.$kode_transaksi.'">
                                                        <i class="bi bi-repeat"></i> Update Manual
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                        ';
                        echo '  <div class="card-body">';
                        echo ' 
                                <div class="row mb-2">
                                    <div class="col-4"><small>Kode Transaksi</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$kode_transaksi.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Tanggal/Jam</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.date('d/m/Y H:i',strtotime($datetime)).'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Subtotal</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$tagihan_format.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>PPN</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$ppn_pph_format.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Biaya Layanan</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$biaya_layanan_format.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Biaya Lain-lain</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$biaya_lain_lain_format.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Potongan Lain-lain</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$potongan_lain_lain_format.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Total Tagihan</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-dark text-decoration-underline">'.$jumlah_format.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Log Pembayaran</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$LogPembayaran.'</small></div>
                                </div>  
                                <div class="row mb-2">
                                    <div class="col-4"><small>Status Transaksi</small></div>
                                    <div class="col-1"><small>:</small></div>
                                    <div class="col-7"><small class="text text-grayish">'.$label_status.'</small></div>
                                </div>  
                        ';
                        echo '';
                        echo '  </div>';
                        if($status=="Pending"){
                            echo '
                                <div class="card-footer text-center">
                                    <button type="button" class="btn btn-md btn-success btn-rounded btn-block" data-bs-toggle="modal" data-bs-target="#ModalBayarEvent" data-id="'.$kode_transaksi.'">
                                        <i class="bi bi-coin"></i> Bayar
                                    </button>
                                </div>
                            ';
                        }
                        echo '</div>';
                    }
                }
            ?>
        </div>
    </div>
</section>