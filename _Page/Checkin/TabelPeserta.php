<?php
    //koneksi dan session
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    
    //Inisialisasi Variabel
    $nama_event = "-";
    $kategori   = "-";

    //Validasi id_event
    if(empty($_POST['id_event'])){
        echo '
            <tr>
                <td class="text-center" colspan="8">
                    <small class="text-danger">Pilih Event Terlebih Dulu Pada Tombol Filter Di Bagian Atas Konten Ini!</small>
                </td>
            </tr>
            <script>$("#title_data_tabel").html("");</script>
        ';
        exit;
    }

    //Validasi id_event_kategorii
    if(empty($_POST['id_event_kategori'])){
        echo '
            <tr>
                <td class="text-center" colspan="8">
                    <small class="text-danger">Pilih Kategori Event Terlebih Dulu Pada Tombol Filter Di Bagian Atas Konten Ini!</small>
                </td>
            </tr>
            <script>$("#title_data_tabel").html("");</script>
        ';
        exit;
    }

    //Buat Variabelnya
    $id_event           = $_POST['id_event'];
    $id_event_kategori = $_POST['id_event_kategori'];

    //Buka Event dan Kategori
    $nama_event = GetDetailData($Conn,'event','id_event',$id_event,'nama_event');
    $kategori   = GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'kategori');

    //Keyword_by
    if(!empty($_POST['keyword_by'])){
        $keyword_by=$_POST['keyword_by'];
    }else{
        $keyword_by="";
    }

    //keyword
    if(!empty($_POST['keyword'])){
        $keyword=$_POST['keyword'];
    }else{
        $keyword="";
    }

    //batas
    if(!empty($_POST['batas'])){
        $batas=$_POST['batas'];
    }else{
        $batas="10";
    }

    //ShortBy
    if(!empty($_POST['ShortBy'])){
        $ShortBy=$_POST['ShortBy'];
    }else{
        $ShortBy="DESC";
    }
    //OrderBy
    if(!empty($_POST['OrderBy'])){
        $OrderBy=$_POST['OrderBy'];
    }else{
        $OrderBy="datetime";
    }

    //Atur Page
    if(!empty($_POST['page'])){
        $page=$_POST['page'];
        $posisi = ( $page - 1 ) * $batas;
    }else{
        $page="1";
        $posisi = 0;
    }

    //Hitung Jumlah Data
    if(empty($keyword_by)){
        if(empty($keyword)){
            $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta  FROM event_peserta WHERE id_event_kategori='$id_event_kategori'"));
        }else{
            $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta  FROM event_peserta WHERE (id_event_kategori='$id_event_kategori') AND (nama like '%$keyword%' OR email like '%$keyword%' OR status like '%$keyword%')"));
        }
    }else{
        if(empty($keyword)){
            $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta  FROM event_peserta WHERE id_event_kategori='$id_event_kategori'"));
        }else{
            $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta  FROM event_peserta WHERE (id_event_kategori='$id_event_kategori') AND ($keyword_by like '%$keyword%')"));
        }
    }
        
    //Mengatur Halaman
    $JmlHalaman = ceil($jml_data/$batas); 
    if(empty($jml_data)){
        echo '
            <tr>
                <td colspan="8" class="text-center">
                    <small class="text-danger">Tidak Ada Data Yang Ditampilkan!</small>
                </td>
            </tr>
        ';
        exit;
    }
    $no = 1+$posisi;
    //KONDISI PENGATURAN MASING FILTER
    if(empty($keyword_by)){
        if(empty($keyword)){
            $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE id_event_kategori='$id_event_kategori' ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
        }else{
            $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE (id_event_kategori='$id_event_kategori') AND (nama like '%$keyword%' OR email like '%$keyword%' OR status like '%$keyword%') ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
        }
    }else{
        if(empty($keyword)){
            $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE id_event_kategori='$id_event_kategori' ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
        }else{
            $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE (id_event_kategori='$id_event_kategori') AND ($keyword_by like '%$keyword%') ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
        }
    }
    while ($data = mysqli_fetch_array($query)) {
        $id_event_peserta= $data['id_event_peserta'];
        $nama= $data['nama'];
        $email= $data['email'];
        $biaya_pendaftaran= $data['biaya_pendaftaran'];
        $datetime= $data['datetime'];
        $status= $data['status'];

        //Format Tanggal
        $strtotime=strtotime($datetime);
        $datetime_format=date('d/m/Y H:i', $strtotime);

        //Buka BIB
        $bib = GetDetailData($Conn,'event_bib','id_event_peserta',$id_event_peserta,'bib');
        if(empty($bib)){
            $bib="-";
        }
        
        //Datetime Checkin
        $datetime_scan = GetDetailData($Conn,'event_checkin','id_event_peserta',$id_event_peserta,'datetime_scan');
        if(empty($datetime_scan)){
            $datetime_scan_format   = "-";
        }else{
            $datetime_scan_format   = date('d/m/Y H:i', strtotime($datetime_scan));
        }

        if($status=="Lunas"){
            $bg_status='<span class="badge badge-success">Lunas</span>';
        }else{
            $bg_status='<span class="badge badge-danger">'.$status.'</span>';
        }

        //Cek Status Pengiriman Email
        $send_email = GetDetailData($Conn,'event_bib','id_event_peserta',$id_event_peserta,'send_email');
        if($send_email==1){
            $send_email_label='<span class="badge badge-success"><i class="bi bi-check-circle"></i> Success</span>';
        }else{
            $send_email_label='<span class="badge badge-danger"><i class="bi bi-x-circle"></i> None</span>';
        }
        

        echo '
            <tr>
                <td><small>'.$no.'</small></td>
                <td><small>'.$datetime_format.'</small></td>
                <td>
                    <a href="javascript:void(0);" data-bs-toggle="modal" data-bs-target="#ModalDetailPeserta" data-id="'.$id_event_peserta.'">
                        <small>'.$nama.'</small>
                    </a>
                </td>
                <td><small>'.$email.'</small></td>
                <td><small>'.$bib.'</small></td>
                <td><small>'.$bg_status.'</small></td>
                <td><small>'.$datetime_scan_format.'</small></td>
                <td><small>'.$send_email_label.'</small></td>
            </tr>
        ';
        $no++;
    }
?>
<script>
    //Creat Javascript Variabel
    var data_count=<?php echo $jml_data; ?>;
    var page_count=<?php echo $JmlHalaman; ?>;
    var curent_page=<?php echo $page; ?>;

    //Variabel Nama Event
    var nama_event="<?php echo $nama_event; ?>";
    var kategori="<?php echo $kategori; ?>";

    //Tempelkan Nama Event
    $('#title_data_tabel').html('<h3>'+nama_event+'</h3> '+kategori+'');

    //Put Into Pagging Element
    $('#data_count').html('Data : '+data_count+' Record');
    $('#page_info').html('Page '+curent_page+' / '+page_count+'');
    
    //Set Pagging Button
    if(curent_page==1){
        $('#prev_button').prop('disabled', true);
    }else{
        $('#prev_button').prop('disabled', false);
    }
    if(page_count<=curent_page){
        $('#next_button').prop('disabled', true);
    }else{
        $('#next_button').prop('disabled', false);
    }

    //Tempelkan Opsi Tombol Lain
    if(data_count!==0){
        $('#button_option_table').html(`
            <button type="button" class="btn btn-sm btn-outline-warning"  data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-three-dots-vertical"></i> Option
            </button>
            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow" style="">
                <li class="dropdown-header text-start">
                    <h6>Option</h6>
                </li>
                <li>
                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalExport">
                        <i class="bi bi-download"></i> Export
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalBibGenerateBib">
                        <i class="bi bi-arrow-clockwise"></i> Generate BIB
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#ModalKirimEmail">
                        <i class="bi bi-send"></i> Send QR
                    </a>
                </li>
            </ul>
        `);
    }
</script>