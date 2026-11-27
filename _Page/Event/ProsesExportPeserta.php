<?php
    //koneksi dan session
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    date_default_timezone_set("Asia/Jakarta");

    //Validasi Session
    if(empty($SessionIdAkses)){
        echo 'Sesi akses sudah berakhir, silahkan login ulang!';
        exit;
    }

    //Tangkap id_event
    if(empty($_GET['id_event'])){
        echo 'ID Event Tidak Boleh Kosong!';
        exit;
    }

    //Buat Variabel id_event dan Sanitize
    $id_event=validateAndSanitizeInput($_GET['id_event']);

    //Buka Nama Event
    $nama_event=GetDetailData($Conn,'event','id_event',$id_event,'nama_event');

    //Hitung Jumlah Data
    $jml_data = mysqli_num_rows(mysqli_query($Conn, "SELECT*FROM event_peserta WHERE id_event='$id_event'"));

    if(empty($jml_data)){
        echo 'Tidak Ada Data Peserta Pada Event Ini <b>'.$nama_event.'</b> ini.';
        exit;
    }

    //Hitung Jumlah Assesmnet FORM
    $jumlah_assesment = mysqli_num_rows(mysqli_query($Conn, "SELECT*FROM event_assesment_form WHERE id_event='$id_event'"));

    //Jumlah Total Kolom
    $jumlah_total_kolom=$jumlah_assesment+8;
    echo '
        <html>
            <head>
                <title>Laporan Transaksi</title>
                <style>
                    /* Menentukan style untuk elemen tabel */
                    table {
                        width: 100%;
                        border-collapse: collapse;
                    }
                    
                    /* Menentukan style untuk setiap baris dalam tabel */
                    table tr {
                        background-color: #ffffffff;
                    }
                    table thead tr td {
                        text-align: center;
                        background-color: #d3d1d1ff;
                    }

                    /* Menentukan style untuk sel dalam tabel (td) */
                    table tr td {
                        padding: 8px;
                        border: 1px solid #ddd;
                    }

                    /* Menambahkan style untuk kolom header tabel */
                    table th {
                        background-color: #4CAF50;
                        color: white;
                        padding: 8px;
                        border: 1px solid #ddd;
                    }
                    .export_button {
                        background-color: #4CAF50;
                        color: white;
                        padding: 8px;
                        border: 1px solid #ddd;
                        margin-top: 10px;
                    }
                </style>
            </head>
    ';
    echo '<body>';
    echo '<table>';
    //Table Header
    echo '  <thead>';
    echo '      <tr><td colspan="'.$jumlah_total_kolom.'"><b>'.$nama_event.'</b></td></tr>';
    echo '      <tr>';
    echo '          <td rowspan="2" align="center"><b>No</b></td>';
    echo '          <td rowspan="2" align="center"><b>Tgl/Jam</b></td>';
    echo '          <td rowspan="2" align="center"><b>Member</b></td>';
    echo '          <td rowspan="2" align="center"><b>Nama Peserta</b></td>';
    echo '          <td rowspan="2" align="center"><b>Email</b></td>';
    echo '          <td rowspan="2" align="center"><b>Kategori</b></td>';
    
    //Marge Kolom Table Jika Ada Assesment Form Untuk Menampilkan Hasil Assesment Secara Dinamis
    if(!empty($jumlah_assesment)){
        echo '<td colspan="'.$jumlah_assesment.'" align="center"><b>Assesment Form</b></td>';
    }

    echo '';
    echo '          <td rowspan="2" align="center"><b>Biaya</b></td>';
    echo '          <td rowspan="2" align="center"><b>Status</b></td>';
    echo '          <td rowspan="2" align="center"><b>Tgl.Bayar</b></td>';
    echo '      </tr>';

    //Jika Ada Assesmen
        if(!empty($jumlah_assesment)){
        echo '<tr>';
        //Buka Data Assesment Dan Tampilkan Sebagai Kolom
        $query_assesment = mysqli_query($Conn, "SELECT id_event_assesment_form, form_name FROM event_assesment_form WHERE id_event='$id_event'");
        while ($data_assesment = mysqli_fetch_array($query_assesment)) {
            $id_event_assesment_form= $data_assesment['id_event_assesment_form'];
            $form_name= $data_assesment['form_name'];
            echo '<td><b>'.$form_name.'</b></td>';
        }
        echo '</tr>';
    }

    echo '  </thead>';
    echo '  <tbody>';
    //Data Sudah Pasti Ada Karena Sudah Di Validasi Di Awal, Selanjutnya tampilkan
    $no=1;
    $query_peserta = mysqli_query($Conn, "SELECT * FROM event_peserta WHERE id_event='$id_event'");
    while ($data_peserta = mysqli_fetch_array($query_peserta)) {
        $id_event_peserta   = $data_peserta['id_event_peserta'];
        $id_event_kategori  = $data_peserta['id_event_kategori'];
        $id_member          = $data_peserta['id_member'];
        $nama               = $data_peserta['nama'];
        $email              = $data_peserta['email'];
        $biaya_pendaftaran  = $data_peserta['biaya_pendaftaran'];
        $datetime           = date('d/m/Y H:i',strtotime($data_peserta['datetime']));
        $status             = $data_peserta['status'];
        $tgl_bayar="-";
        if($status=="Lunas"){
            if(!empty($data_peserta['kode_transaksi'])){
                $kode_transaksi   = $data_peserta['kode_transaksi'];
                $tgl_bayar=GetDetailData($Conn,'transaksi_payment ','kode_transaksi',$kode_transaksi,'datetime');
            }
        }
        
        
        //Buka nama member dari table member
        $nama_member=GetDetailData($Conn,'member','id_member',$id_member,'nama');

        //Buka nama kategori event dari table event_kategori
        $nama_kategori=GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'kategori');

        echo '<tr>';
        echo '  <td align="center">'.$no.'</td>';
        echo '  <td>'.$datetime.'</td>';
        echo '  <td>'.$nama_member.'</td>';
        echo '  <td>'.$nama.'</td>';
        echo '  <td>'.$email.'</td>';
        echo '  <td>'.$nama_kategori.'</td>';
        //Buka Data Assesment Dan Tampilkan Sebagai Kolom
        $query_assesment_data = mysqli_query($Conn, "SELECT id_event_assesment_form FROM event_assesment_form WHERE id_event='$id_event'");
        while ($data_assesment_data = mysqli_fetch_array($query_assesment_data)) {
            $id_event_assesment_form= $data_assesment_data['id_event_assesment_form'];

            //Buka data event_assesment berdasarkan id_event_peserta dan id_event_assesment_form
            $Qry = $Conn->prepare("SELECT * FROM event_assesment WHERE id_event_peserta = ? AND id_event_assesment_form = ?");
            $Qry->bind_param("ss", $id_event_peserta, $id_event_assesment_form);
            if (!$Qry->execute()) {
                $assesment_value=$Conn->error;
            }
            $Result = $Qry->get_result();
            $Data = $Result->fetch_assoc();
            $Qry->close();
            $assesment_value = $Data['assesment_value'];
            echo '<td>'.$assesment_value.'</td>';
        }
        echo '  <td>'.$biaya_pendaftaran.'</td>';
        echo '  <td>'.$status.'</td>';
        echo '  <td>'.$tgl_bayar.'</td>';
        echo '</tr>';
        $no++;
    }
    echo '';
    echo '  </tbody>';
    echo '</table>';
    echo '  <br><br><a href="ExportPesertaToExcel.php?id_event='.$id_event.'" class="export_button">Export To Excel</a>';
    echo '</body>';
    echo '</html>';
?>

