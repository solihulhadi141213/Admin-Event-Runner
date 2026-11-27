<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    if(empty($SessionIdAkses)){
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                Sesi Akses Sudah Berakhir, Silahkan Login Uang!
            </div>
        ';
        exit;
    }
    if(empty($_POST['id_event'])){
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                ID Event Tidak Boleh Kosong!
            </div>
        ';
        exit;
    }
    if(empty($_POST['id_member'])){
        echo '
            <div class="alert alert-warning border-1 alert-dismissible fade show" role="alert">
                ID Member Tidak Boleh Kosong!
            </div>
        ';
        exit;
    }
    //Buat Variabel
    $id_event   =validateAndSanitizeInput($_POST['id_event']);
    $id_member  =validateAndSanitizeInput($_POST['id_member']);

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
    
    echo '
        <input type="hidden" name="Page" value="Event">
        <input type="hidden" name="Sub" value="DetailPeserta">
        <input type="hidden" name="id1" value="'.$id_event.'">
        <input type="hidden" name="id2" value="'.$id_member.'">
    ';
    echo '
        <div class="row mb-3">
            <div class="col-12 mb-2"><b># Informasi Member</b></div>
            <div class="col-12 mb-2">
                <div class="row mb-2">
                    <div class="col col-md-4"><small class="credit">ID Member</small></div>
                    <div class="col col-md-8"><small><code class="text text-grayish">'.$id_member.'</code></small></div>
                </div>
                <div class="row mb-2">
                    <div class="col col-md-4"><small class="credit">Nama Member</small></div>
                    <div class="col col-md-8"><small class="text text-grayish">'.$nama.'</small></div>
                </div>
                <div class="row mb-2">
                    <div class="col col-md-4"><small class="credit">Kontak Member</small></div>
                    <div class="col col-md-8"><small class="text text-grayish">'.$kontak.'</small></div>
                </div>
                <div class="row mb-2">
                    <div class="col col-md-4"><small class="credit">Email Member</small></div>
                    <div class="col col-md-8"><small class="text text-grayish">'.$email.'</small></div>
                </div>
            </div>
        </div>
    ';
?>
    <div class="row mb-3">
        <div class="col-12 mb-2"><b># Daftar Peserta</b></div>
        <div class="col-12 mb-2">
            <div class="table table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th><b>No</b></th>
                            <th><b>Tgl.Daftar</b></th>
                            <th><b>Nama Peserta</b></th>
                            <th><b>Email</b></th>
                            <th><b>Kategori</b></th>
                            <th><b>Biaya</b></th>
                            <th><b>Status</b></th>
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
                                $biaya_pendaftaran_format='' . number_format($biaya_pendaftaran, 0, ',', '.');
                                //routing status
                                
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
                                echo '
                                    <tr>
                                        <td><small>'.$no.'</small></td>
                                        <td><small>'.date('d/m/Y H:i T',strtotime($datetime)).'</small></td>
                                        <td><small>'.$nama.'</small></td>
                                        <td><small>'.$email.'</small></td>
                                        <td><small>'.$kategori.'</small></td>
                                        <td><small>'.$biaya_pendaftaran_format.'</small></td>
                                        <td><small>'.$LabelStatus.'</small></td>
                                    </tr>
                                ';
                                $no++;
                            }

                            //Format subtotal
                            $subtotal_format='' . number_format($subtotal, 0, ',', '.');
                            echo '
                                <tr>
                                    <td colspan="5"><b>Subtotal</b></td>
                                    <td><b>'.$subtotal_format.'</b></td>
                                    <td></td>
                                </tr>
                            ';
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>