<?php
    // Json Header
    header('Content-Type: application/json');

    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    //Validasi Tangkap Data
    if(empty($_POST['id_event_peserta'])){
        $response = [
            'status' => 'failed',
            'message' => 'Tidak Ada ID Peserta Yang Ditangkap Oleh Sistem!',
        ];
        echo json_encode($response);
        exit;
    }

    //Buat Variabelnya
    $id_event_peserta = $_POST['id_event_peserta'];

    //Carii pada database
    $Qry = $Conn->prepare("SELECT * FROM event_peserta WHERE id_event_peserta = ?");
    if (!$Qry) {
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi kesalahan prepare statement: ' . $Conn->error
        ];
        echo json_encode($response);
        exit;
    }

    $Qry->bind_param("s", $id_event_peserta);
    if (!$Qry->execute()) {
        $error = $Conn->error;
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi Kesalahan / Execute query gagal : '.$error
        ];
        echo json_encode($response);
        exit;
    }

    $Result = $Qry->get_result();
    
    // Cek apakah data ditemukan
    if ($Result->num_rows === 0) {
        $response = [
            'status' => 'failed',
            'message' => 'Data peserta tidak ditemukan!'
        ];
        echo json_encode($response);
        exit;
    }
    $Data = $Result->fetch_assoc();
    $Qry->close();

    // Jika Ada Buat Variabel
    $id_event           = $Data['id_event'];
    $id_event_kategori  = $Data['id_event_kategori'];
    $nama_peserta       = $Data['nama'];
    $datetime_scan      = date('Y-m-d H:i:s');

    // Cek Apakah Sudah Checkin
    $id_event_checkin = GetDetailData($Conn, 'event_checkin', 'id_event_peserta', $id_event_peserta, 'id_event_checkin');

    // Apabila Sudah Ada
    if(!empty($id_event_checkin)){
        $datetime_scan = GetDetailData($Conn, 'event_checkin', 'id_event_peserta', $id_event_peserta, 'datetime_scan');
        $datetime_scan_format = date('d/m/Y H:i', strtotime($datetime_scan));
        
        $response = [
            'status' => 'failed',
            'message' => 'Peserta atas nama : '.$nama_peserta.' sudah melakukan scan pada '.$datetime_scan_format
        ];
        echo json_encode($response);
        exit;
    }

    // Jika belum Simpan Data
    $query = "INSERT INTO event_checkin (id_event, id_event_kategori, id_event_peserta, datetime_scan) VALUES (?, ?, ?, ?)";

    $stmt = $Conn->prepare($query);
    if (!$stmt) {
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi kesalahan prepare INSERT: ' . $Conn->error,
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }
    $stmt->bind_param("siss", $id_event, $id_event_kategori, $id_event_peserta, $datetime_scan);

    if ($stmt->execute()) {
        $affected_rows = $stmt->affected_rows;
        // Ambil nama peserta lagi untuk konfirmasi
        $nama_peserta_confirmed = GetDetailData($Conn, 'event_peserta', 'id_event_peserta', $id_event_peserta, 'nama');
        
        $response = [
            'status' => 'success',
            'message' => 'Check in berhasil untuk peserta atas nama : '.$nama_peserta_confirmed
        ];
        echo json_encode($response);
    } else {
        $error = $stmt->error;
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi kesalahan pada saat menyimpan data: ' . $error
        ];
        echo json_encode($response);
    }

    $stmt->close();
    $Conn->close();
?>