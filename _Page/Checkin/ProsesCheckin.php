<?php
    // Json Header
    header('Content-Type: application/json');

    // Enable error reporting untuk debugging
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";

    // Log untuk debugging
    $debug_log = [];
    $debug_log[] = "Script started";

    // Cek metode request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $response = [
            'status' => 'failed',
            'message' => 'Method tidak diizinkan. Harus POST.',
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    // Jika Tidak Ada Data
    if(empty($_POST['qr_data'])){
        $debug_log[] = "QR data kosong";
        $response = [
            'status' => 'failed',
            'message' => 'Tidak Ada Data Yang Dibaca',
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    // Buat Variabel
    $qr_data = $_POST['qr_data'];
    $debug_log[] = "QR Data diterima: " . $qr_data;

    // Cek koneksi database
    if (!$Conn) {
        $debug_log[] = "Koneksi database gagal";
        $response = [
            'status' => 'failed',
            'message' => 'Koneksi database gagal',
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }
    $debug_log[] = "Koneksi database berhasil";

    // Cari Pada Database
    $Qry = $Conn->prepare("SELECT * FROM event_peserta WHERE id_event_peserta = ?");
    if (!$Qry) {
        $debug_log[] = "Prepare statement gagal: " . $Conn->error;
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi kesalahan prepare statement: ' . $Conn->error,
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    $Qry->bind_param("s", $qr_data);
    if (!$Qry->execute()) {
        $error = $Conn->error;
        $debug_log[] = "Execute query gagal: " . $error;
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi Kesalahan : '.$error,
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    $Result = $Qry->get_result();
    $debug_log[] = "Query executed, rows found: " . $Result->num_rows;

    // Cek apakah data ditemukan
    if ($Result->num_rows === 0) {
        $debug_log[] = "Data peserta tidak ditemukan untuk ID: " . $qr_data;
        $response = [
            'status' => 'failed',
            'message' => 'Data peserta dengan id : '.$qr_data.' tidak ditemukan!',
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    $Data = $Result->fetch_assoc();
    $Qry->close();
    $debug_log[] = "Data peserta ditemukan: " . $Data['nama'];

    // Jika Ada Buat Variabel
    $id_event           = $Data['id_event'];
    $id_event_kategori  = $Data['id_event_kategori'];
    $nama_peserta       = $Data['nama'];
    $datetime_scan      = date('Y-m-d H:i:s');

    $debug_log[] = "Data extracted - Event: $id_event, Kategori: $id_event_kategori, Nama: $nama_peserta";

    // Cek Apakah Sudah Checkin
    $id_event_checkin = GetDetailData($Conn, 'event_checkin', 'id_event_peserta', $qr_data, 'id_event_checkin');
    $debug_log[] = "Cek checkin existing: " . ($id_event_checkin ? "Sudah checkin - ID: $id_event_checkin" : "Belum checkin");

    // Apabila Sudah Ada
    if(!empty($id_event_checkin)){
        $datetime_scan = GetDetailData($Conn, 'event_checkin', 'id_event_peserta', $qr_data, 'datetime_scan');
        $datetime_scan_format = date('d/m/Y H:i', strtotime($datetime_scan));
        $debug_log[] = "Peserta sudah checkin pada: " . $datetime_scan_format;
        
        $response = [
            'status' => 'failed',
            'message' => 'Peserta atas nama : '.$nama_peserta.' sudah melakukan scan pada '.$datetime_scan_format,
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    // Jika belum Simpan Data
    $query = "INSERT INTO event_checkin (id_event, id_event_kategori, id_event_peserta, datetime_scan) VALUES (?, ?, ?, ?)";
    $debug_log[] = "Preparing INSERT query: " . $query;

    $stmt = $Conn->prepare($query);
    if (!$stmt) {
        $debug_log[] = "Prepare INSERT gagal: " . $Conn->error;
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi kesalahan prepare INSERT: ' . $Conn->error,
            'debug' => $debug_log
        ];
        echo json_encode($response);
        exit;
    }

    $stmt->bind_param("siss", $id_event, $id_event_kategori, $qr_data, $datetime_scan);
    $debug_log[] = "Parameters bound: id_event=$id_event, id_event_kategori=$id_event_kategori, qr_data=$qr_data, datetime_scan=$datetime_scan";

    if ($stmt->execute()) {
        $debug_log[] = "INSERT executed successfully";
        $affected_rows = $stmt->affected_rows;
        $debug_log[] = "Affected rows: " . $affected_rows;
        
        // Ambil nama peserta lagi untuk konfirmasi
        $nama_peserta_confirmed = GetDetailData($Conn, 'event_peserta', 'id_event_peserta', $qr_data, 'nama');
        $debug_log[] = "Nama peserta confirmed: " . $nama_peserta_confirmed;
        
        $response = [
            'status' => 'success',
            'message' => 'Check in berhasil untuk peserta atas nama : '.$nama_peserta_confirmed,
            'debug' => $debug_log
        ];
        echo json_encode($response);
    } else {
        $error = $stmt->error;
        $debug_log[] = "Execute INSERT gagal: " . $error;
        $response = [
            'status' => 'failed',
            'message' => 'Terjadi kesalahan pada saat menyimpan data: ' . $error,
            'debug' => $debug_log
        ];
        echo json_encode($response);
    }

    $stmt->close();
    $Conn->close();

    $debug_log[] = "Script completed";
?>