<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Validasi data POST
    if (empty($_POST['id_event_peserta'])) {
        echo '
            <div class="alert alert-danger">
                <small>ID Peserta Tidak Boleh Kosong!</small>
            </div>
        ';
        exit;
    }

    $id_event_peserta = $_POST['id_event_peserta'];

    // Siapkan query dengan prepared statement MySQLi
    $sql = "SELECT * FROM event_peserta WHERE id_event_peserta = ?";
    $stmt = $Conn->prepare($sql);

    if (!$stmt) {
        echo '
            <div class="alert alert-danger">
                <small>Query gagal dipersiapkan! Error: '.$Conn->error.'</small>
            </div>
        ';
        exit;
    }

    // Bind parameter dan eksekusi
    $stmt->bind_param("s", $id_event_peserta);
    $stmt->execute();

    // Ambil hasil
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    // Validasi hasil
    if (!$data) {
        echo '
            <div class="alert alert-warning">
                <small>Data peserta tidak ditemukan.</small>
            </div>
        ';
        exit;
    }

    // Ambil data
    $id_event = $data['id_event'];
    $id_event_kategori = $data['id_event_kategori'];
    $nama = htmlspecialchars($data['nama']);
    $email = htmlspecialchars($data['email']);
    $datetime = $data['datetime'];
    $kode_transaksi = htmlspecialchars($data['kode_transaksi']);
    $status = htmlspecialchars($data['status']);
    $biaya_pendaftaran = isset($data['biaya_pendaftaran']) ? number_format($data['biaya_pendaftaran'], 0, ',', '.') : '-';

    // Format tanggal
    $datetime_format = !empty($datetime) ? date('d/m/Y H:i', strtotime($datetime)) : '-';

    //Buka Informasi Event dan Kategori
    $QryKategori = mysqli_query($Conn, "SELECT * FROM event_kategori WHERE id_event_kategori='$id_event_kategori'");
    $Kategori = mysqli_fetch_assoc($QryKategori);
    $nama_kategori = htmlspecialchars($Kategori['kategori']);
    $id_event = $Kategori['id_event'];

    $QryEvent = mysqli_query($Conn, "SELECT * FROM event WHERE id_event='$id_event'");
    $Event = mysqli_fetch_assoc($QryEvent);
    $nama_event = htmlspecialchars($Event['nama_event']);

    //BIB Peserta
    $QryBib = mysqli_query($Conn, "SELECT bib FROM event_bib WHERE id_event_peserta='$id_event_peserta'");
    $BibData = mysqli_fetch_assoc($QryBib);
    if(empty($BibData['bib'])){
        $bib = "-";
        $qr_link = "-";
    }else{
        $bib = htmlspecialchars($BibData['bib']);
        $qr_link = '<a href="'.$base_url.'/qr_code.php?id='.$id_event_peserta.'&bib='.$bib.'" target="_blank">'.$base_url.'/qr_code.php?id='.$id_event_peserta.'&bib='.$bib.'</a>';
    }
    

    // Tampilkan data
    echo '
        <div class="row mb-2">
            <div class="col-12"><b><small>A. Informasi Event</small></b></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Nama Event</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$nama_event.'</small></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Kategori</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$nama_kategori.'</small></small></div>
        </div>
        <div class="row mb-2 mt-3">
            <div class="col-12"><b><small>B. Informasi Peserta</small></b></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>ID Peserta</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><code class="text-dark">'.$id_event_peserta.'</code></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>BIB Peserta</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><code class="text-dark">'.$bib.'</code></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Nama Peserta</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$nama.'</small></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Email</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$email.'</small></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Tanggal Daftar</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$datetime_format.'</small></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Biaya Pendaftaran</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>Rp '.$biaya_pendaftaran.'</small></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>Status</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$status.'</small></small></div>
        </div>
        <div class="row mb-2">
            <div class="col-5"><small>QR URL</small></div>
            <div class="col-1 text-center"><small>:</small></div>
            <div class="col-6"><small><small>'.$qr_link.'</small></small></div>
        </div>
    ';

    //Menampilkan Log Pembayaran berdasarkan kode_transaksi
    if(!empty($kode_transaksi)){
        $query_transaksi_payment = mysqli_query($Conn, "SELECT datetime FROM transaksi_payment WHERE kode_transaksi='$kode_transaksi' AND status='Lunas'");
        while ($data_transaksi_payment = mysqli_fetch_array($query_transaksi_payment)) {
            if(!empty($data_transaksi_payment['datetime'])){
                $datetime_pembayaran    = $data_transaksi_payment['datetime'];

                //Format Tanggal
                $datetime_pembayaran_format = date('d/m/Y H:i:s', strtotime($datetime_pembayaran));
                echo '
                    <div class="row mb-2">
                        <div class="col-5"><small>Tanggal Bayar</small></div>
                        <div class="col-1 text-center"><small>:</small></div>
                        <div class="col-6"><small><small>'.$datetime_pembayaran_format.'</small></small></div>
                    </div>
                ';
            }
        }
    }
    

    //Menampilkan Informasi Assesment
    $cek_assesment = mysqli_num_rows(mysqli_query($Conn, "SELECT id_event_assesment_form FROM event_assesment_form WHERE id_event='$id_event'"));
    if(!empty($cek_assesment)){
        echo '
            <div class="row mb-2 mt-3">
                <div class="col-12"><b><small>C. Assesment Peserta ('.$cek_assesment.')</small></b></div>
            </div>
        ';
        //Looping event_assesment_form berdasarkan id_event
        $query_assesment_form = mysqli_query($Conn, "SELECT*FROM event_assesment_form WHERE id_event='$id_event'");
        while ($data_assesment_form = mysqli_fetch_array($query_assesment_form)) {
            $id_event_assesment_form    = $data_assesment_form['id_event_assesment_form'];
            $form_name                  = $data_assesment_form['form_name'];

            //Inisialisasi Variabel 
            $assesment_value="-";
            //Buka event_assesment berdasarkan id_event_peserta dan id_event_assesment_form
            $query_assesment = mysqli_query($Conn, "SELECT*FROM event_assesment WHERE id_event_peserta='$id_event_peserta' AND id_event_assesment_form='$id_event_assesment_form'");
            while ($data_assesment= mysqli_fetch_array($query_assesment)) {
                $assesment_value= $data_assesment['assesment_value'];
            }
            //Buka event_assesment
            echo '
                <div class="row mb-2">
                    <div class="col-5"><small>'.$form_name.'</small></div>
                    <div class="col-1 text-center"><small>:</small></div>
                    <div class="col-6"><small><small>'.$assesment_value.'</small></small></div>
                </div>
            ';
        }
    }

    // Tutup statement
    $stmt->close();
?>
