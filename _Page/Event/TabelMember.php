<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";
    
    $JmlHalaman=0;
    $page=0;
    //Validasi Akses
    if(empty($SessionIdAkses)){
        echo '
            <tr>
                <td colspan="5" class="text-center">
                    <small class="text-danger">Sesi Akses Sudah Berakhir! Silahkan Login Ulang!</small>
                </td>
            </tr>
        ';
        exit;
    }
    if(empty($_POST['id_event'])){
        echo '
            <tr>
                <td colspan="5" class="text-center">
                    <small class="text-danger">ID Event Tidak Boleh Kosong!</small>
                </td>
            </tr>
        ';
        exit;
    }
    $id_event=$_POST['id_event'];

    //keyword_member
    if(!empty($_POST['keyword_member'])){
        $keyword=$_POST['keyword_member'];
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
        $OrderBy="datetime ";
    }
    //Atur Page
    if(!empty($_POST['page'])){
        $page=$_POST['page'];
        $posisi = ( $page - 1 ) * $batas;
    }else{
        $page="1";
        $posisi = 0;
    }

    if(empty($keyword)){
        $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_member FROM member "));
    }else{
        $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_member FROM member WHERE nama like '%$keyword%' OR kontak like '%$keyword%' OR email like '%$keyword%'"));
    }
    
    //Mengatur Halaman
    $JmlHalaman = ceil($jml_data/$batas); 
    if(empty($jml_data)){
        echo '
            <tr>
                <td colspan="5" class="text-center">
                    <small class="text-danger">Tidak Ada Data Yang Ditampilkan!</small>
                </td>
            </tr>
        ';
    }else{
        $no = 1+$posisi;
        //KONDISI PENGATURAN MASING FILTER
        if(empty($keyword)){
            $query = mysqli_query($Conn, "SELECT*FROM member  ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
        }else{
            $query = mysqli_query($Conn, "SELECT*FROM member  WHERE nama like '%$keyword%' OR kontak like '%$keyword%' OR email like '%$keyword%' ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
        }
        while ($data = mysqli_fetch_array($query)) {
            $id_member = $data['id_member'];
            $nama= $data['nama'];
            $kontak= $data['kontak'];
            $email= $data['email'];
            echo '
                <tr>
                    <td><small>'.$no.'</small></td>
                    <td><small>'.$nama.'</small></td>
                    <td><small>'.$email.'</small></td>
                    <td><small>'.$kontak.'</small></td>
                    <td>
                        <button type="button" class="btn btn-sm btn-primary btn-floating" data-bs-toggle="modal" data-bs-target="#ModalTambahPeserta" data-id1="'.$id_event .'" data-id2="'.$id_member .'">
                            <i class="bi bi-check"></i>
                        </button>
                    </td>
                </tr>
            ';
            $no++;
        }
    }
?>
<script>
    //Creat Javascript Variabel
    var page_count=<?php echo $JmlHalaman; ?>;
    var curent_page=<?php echo $page; ?>;
    
    //Put Into Pagging Element
    $('#page_info_member').html('Page '+curent_page+' Of '+page_count+'');
    
    //Set Pagging Button
    if(curent_page==1){
        $('#prev_button_member').prop('disabled', true);
    }else{
        $('#prev_button_member').prop('disabled', false);
    }
    if(page_count<=curent_page){
        $('#next_button_member').prop('disabled', true);
    }else{
        $('#next_button_member').prop('disabled', false);
    }
</script>