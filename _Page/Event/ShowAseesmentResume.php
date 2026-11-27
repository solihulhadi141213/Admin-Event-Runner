<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";

    //Inisiasi Halaman
    $prev="";
    $next="";
    $page="";
    $JmlHalaman="";
    //Validasi Kelengkapan Data
    if (empty($SessionIdAkses)) {
        echo '
            <tr>
                <td colspan="8" class="text-center">
                    Sesi Akses Sudah Berakhir, Silahkan Login Ulang!
                </td>
            </tr>
        ';
    } else {
        if (empty($_POST['id_event'])) {
            echo '
                <tr>
                    <td colspan="8" class="text-center">
                        ID Event Tidak Boleh Kosong!
                    </td>
                </tr>
            ';
        } else {
            $id_event = validateAndSanitizeInput($_POST['id_event']);
            // Validasi apakah data event ada di database
            $id_event_validasi = GetDetailData($Conn, 'event', 'id_event', $id_event, 'id_event');
            if (empty($id_event_validasi)) {
                echo '
                    <tr>
                        <td colspan="8" class="text-center">
                            Data Yang Anda Pilih Tidak Ditemukan Pada Database!
                        </td>
                    </tr>
                ';
            } else {
                
                //batas
                $batas="10";
                $ShortBy="DESC";
                $OrderBy="datetime";
                
                //Atur Page
                if(!empty($_POST['page_assesment_resume'])){
                    $page=$_POST['page_assesment_resume'];
                    $posisi = ( $page - 1 ) * $batas;
                }else{
                    $page="1";
                    $posisi = 0;
                }

                //Hitung Jumlah Data
                $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_peserta FROM event_peserta WHERE id_event='$id_event'"));
                
                //jumlah kolom
                $jumlah_kolom = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_assesment_form  FROM event_assesment_form WHERE id_event='$id_event'"));
                $jumlah_kolom=2+$jumlah_kolom;
                //Hitung Jumlah Halaman
                $JmlHalaman = ceil($jml_data/$batas); 
                $prev=$page-1;
                $next=$page+1;
                if($next>$JmlHalaman){
                    $next=$page;
                }else{
                    $next=$page+1;
                }
                if($prev<"1"){
                    $prev="1";
                }else{
                    $prev=$page-1;
                }
                //Apabila Tidak Ada Data Peserta
                if (empty($jml_data)) {
                    echo '
                        <tr>
                            <td colspan="'.$jumlah_kolom.'" class="text-center">
                                Data Peserta Tidak Ditemukan!
                            </td>
                        </tr>
                    ';
                }else {
                    $no = 1+$posisi;
                    $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE id_event='$id_event' ORDER BY $OrderBy $ShortBy LIMIT $posisi, $batas");
                    while ($data = mysqli_fetch_array($query)) {
                        $id_event_peserta= $data['id_event_peserta'];
                        $id_event_kategori= $data['id_event_kategori'];
                        $id_member= $data['id_member'];
                        $nama= $data['nama'];
                        $email= $data['email'];
                        
                        echo '<tr>';
                        echo '  <td class="text-left"><small>'.$no.'</small></td>';
                        echo '  <td class="text-left"><small>'.$nama.'</small></td>';
                        
                        //Membuka Asesment sebagai kolom
                        $query_assesment = mysqli_query($Conn, "SELECT id_event_assesment_form FROM event_assesment_form WHERE id_event='$id_event' ORDER BY form_name ASC");
                        while ($data_assesment = mysqli_fetch_array($query_assesment)) {
                            $id_event_assesment_form= $data_assesment['id_event_assesment_form'];
                            
                            //Buka Valuenya
                            $Qry = $Conn->prepare("SELECT id_event_assesment, assesment_value, status_assesment FROM event_assesment WHERE id_event_assesment_form = ? AND id_event_peserta = ?");
                            if ($Qry === false) {
                                $ValueForm='<code class="text-danger">'.$Conn->error.'</code>';
                            }
                            // Bind parameter
                            $Qry->bind_param("ss", $id_event_assesment_form, $id_event_peserta);
                            // Eksekusi query
                            if (!$Qry->execute()) {
                                $ValueForm='<code class="text-danger">'.$Conn->error.'</code>';
                            }
                            // Mengambil hasil
                            $Result = $Qry->get_result();
                            $Data = $Result->fetch_assoc();
                            // Menutup statement
                            $Qry->close();
                            // Mengembalikan hasil
                            if (empty($Data['id_event_assesment'])) {
                                $ValueForm='<code class="text-danger">None (Tidak Ada)</code>';
                            } else {
                                $ValueForm=$Data['assesment_value'];
                            }
                            echo '  <td class="text-left"><small>'.$ValueForm.'</small></td>';
                        }
                        echo '';
                        echo '</tr>';
                        $no++;
                    } 
                }
            }
        }
    }
?>
<script>
    var next="<?php echo $next; ?>";
    var prev="<?php echo $prev; ?>";
    var halaman="<?php echo $JmlHalaman; ?>";
    var page="<?php echo $page; ?>";
    //Tempelkan Ke Tombol Halaman
    $('#PrevPageAssesmentResume').val(prev);
    $('#NextPageAssesmentResume').val(next);
    $('#PageButtonAssesmentResume').html(''+page+'/'+halaman+'');
    // Disable prev button if on the first page
    if (page == 1) {
        $('#PrevPageAssesmentResume').prop('disabled', true);
    }else{
        $('#PrevPageAssesmentResume').prop('disabled', false);
    }

    // Disable next button if on the last page
    if (page == halaman) {
        $('#NextPageAssesmentResume').prop('disabled', true);
    }else{
        $('#NextPageAssesmentResume').prop('disabled', false);
    }
</script>
