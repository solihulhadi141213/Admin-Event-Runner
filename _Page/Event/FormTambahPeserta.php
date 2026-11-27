<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    if(empty($SessionIdAkses)){
        echo '
            <div class="alert alert-danger">Sesi Akses Sudah Berakhir! Silahkan Login Ulang!</div>
        ';
        exit;
    }

    if(empty($_POST['id_event'])){
        echo '
            <div class="alert alert-danger">ID Event Tidak Boleh Kosong!</div>
        ';
        exit;
    }

    if(empty($_POST['id_member'])){
        echo '
            <div class="alert alert-danger">ID Member Tidak Boleh Kosong!</div>
        ';
        exit;
    }

    //Buat Variabel
    $id_event=validateAndSanitizeInput($_POST['id_event']);
    $id_member=validateAndSanitizeInput($_POST['id_member']);
    $nama_member=GetDetailData($Conn, 'member', 'id_member', $id_member, 'nama');

    echo '
        <input type="hidden" name="id_event" value="'.$id_event.'">
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="alert alert-info">Anda bisa menambahkan beberapa peserta dengan menggunakan ID Member yang sama</div>
            </div>
        </div>
    ';
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="id_member_pendaftaran">
            <small>ID Member</small>
        </label>
        <input type="text" readonly name="id_member" id="id_member_pendaftaran" class="form-control" value="<?php echo "$id_member"; ?>">
        <small>
            <?php echo "Member: <code>$nama_member</code>"; ?>
        </small>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="id_event_kategori_pendaftaran">
            <small>Kategori Event</small>
        </label>
        <select name="id_event_kategori" id="id_event_kategori_pendaftaran" class="form-control">
            <option value="">Pilih</option>
            <?php
                $query = mysqli_query($Conn, "SELECT id_event_kategori, kategori FROM event_kategori WHERE id_event='$id_event'");
                while ($data = mysqli_fetch_array($query)) {
                    $id_event_kategori= $data['id_event_kategori'];
                    $kategori= $data['kategori'];
                    echo '<option value="'.$id_event_kategori.'">'.$kategori.'</option>';
                }
            ?>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="nama_pendaftaran">
            <small>Nama Peserta</small>
        </label>
        <input type="text" name="nama" id="nama_pendaftaran" class="form-control">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="email_pendaftaran">
            <small>Email Peserta</small>
        </label>
        <input type="email" name="email" id="email_pendaftaran" class="form-control">
    </div>
</div>
<?php
    //Looping Assesment
    $query = mysqli_query($Conn, "SELECT * FROM event_assesment_form  WHERE id_event='$id_event'");
    while ($data = mysqli_fetch_array($query)) {
        $id_event_assesment_form= $data['id_event_assesment_form'];
        $id_event= $data['id_event'];
        $form_name= $data['form_name'];
        $form_type= $data['form_type'];
        $mandatori= $data['mandatori'];
        $alternatif= $data['alternatif'];
        $komentar= $data['komentar'];
        $kategori_list= $data['kategori_list'];
        if($mandatori==true){
            $required="required";
        }else{
            $required="";
        }
        //Menampilkan Form lanjutan
        echo '<div class="row mb-3">';
        echo '  <div class="col-md-12">';
        echo '      <label for="'.$id_event_assesment_form.'">'.$form_name.'</label>';
        if($form_type=="text"){
            echo '<input type="text" name="'.$id_event_assesment_form.'" id="'.$id_event_assesment_form.'" class="form-control" '.$required.'>';
        }
        if($form_type=="textarea"){
            echo '<textarea class="form-control" name="'.$id_event_assesment_form.'" id="'.$id_event_assesment_form.'" '.$required.'></textarea>';
        }
        if($form_type=="file_foto"||$form_type=="file_pdf"){
            echo '<input type="file" name="'.$id_event_assesment_form.'" id="'.$id_event_assesment_form.'" class="form-control" '.$required.'>';
        }
        if($form_type=="select_option"){
            $alternatif_arry=json_decode($alternatif,true);
            echo '<select class="form-control" name="'.$id_event_assesment_form.'" id="'.$id_event_assesment_form.'" '.$required.'>';
            echo '  <option value="">Pilih</option>';
                    foreach ($alternatif_arry as $alternatif_list) {
                        echo '<option value="'.$alternatif_list['value'].'">'.$alternatif_list['display'].'</option>';
                    }
            echo '</select>';
        }
        echo '<small class="text text-grayish">'.$komentar.'</small>';
        echo '  </div>';
        echo '</div>';
    }
?>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="status_pendaftaran">
            <small>Status</small>
        </label>
        <select name="status" id="status_pendaftaran" class="form-control">
            <option value="">Pilih</option>
            <option value="Pending">Pending</option>
            <option value="Lunas">Lunas</option>
        </select>
    </div>
</div>
<script>
    var id_event="<?php echo $id_event; ?>";
    $(".kembali_pilih_member").attr("data-id", id_event);
</script>