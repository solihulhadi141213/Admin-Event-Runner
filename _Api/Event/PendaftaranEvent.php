<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    
    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Pendafataran Event";
    
    // Setting default response
    $code = 201;
    $keterangan = "Terjadi kesalahan";
    $metadata = [];

    // Validasi Metode Pengiriman Data
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan POST";
    } else {
        try {

            // Tangkap Header
            $headers = getallheaders();

            // Validasi x-token tidak boleh kosong
            if (!isset($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
            } else {

                // Tangkap data dan decode
                $raw = file_get_contents('php://input');
                $Tangkap = json_decode($raw, true);

                // Validasi kelengkapan data tidak boleh kosong
                if (!isset($Tangkap['email'])) {
                    $keterangan = "Email Tidak Boleh Kosong";
                } else if (!isset($Tangkap['id_member_login'])) {
                    $keterangan = "ID Member Login Tidak Boleh Kosong";
                } else if (!isset($Tangkap['id_event'])) {
                    $keterangan = "ID Event Tidak Boleh Kosong";
                } else if (!isset($Tangkap['id_event_kategori'])) {
                    $keterangan = "Kategori Event Tidak Boleh Kosong";
                 } else if (!isset($Tangkap['nama'])) {
                    $keterangan = "Nama Peserta Tidak Boleh Kosong";
                } else {
                    // Buat Variabel
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $email = validateAndSanitizeInput($Tangkap['email']);
                    $nama = validateAndSanitizeInput($Tangkap['nama']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                    $id_event_kategori = validateAndSanitizeInput($Tangkap['id_event_kategori']);

                    //Validasi Tipe Dan Karakter Data
                    if (strlen($Tangkap['id_event']) > 36) { 
                        $ValidasiJumlahKarakter= 'ID Event Tidak Valid Karena Terlalu Panjang'; 
                    }else{
                        $ValidasiJumlahKarakter='Valid'; 
                    }
                    if($ValidasiJumlahKarakter!=="Valid"){
                        $keterangan = $ValidasiJumlahKarakter;
                    }else{

                        // Validasi x-token menggunakan prepared statements
                        $stmt = $Conn->prepare("SELECT * FROM api_session WHERE xtoken = ?");
                        $stmt->bind_param("s", $xtoken);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $DataValidasiToken = $result->fetch_assoc();

                        if ($DataValidasiToken) {
                            $datetime_creat = $DataValidasiToken['datetime_creat'];
                            $datetime_expired = $DataValidasiToken['datetime_expired'];

                            // Cek Token Apakah Masih Berlaku
                            if ($now >= $datetime_creat && $now <= $datetime_expired) {
                                $id_api_session = $DataValidasiToken['id_api_session'];
                                $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                                $title_api_key = GetDetailData($Conn, 'setting_api_key', 'id_setting_api_key', $id_setting_api_key, 'title_api_key');
                                
                                // Validasi Email dan Password
                                $stmt = $Conn->prepare("SELECT * FROM member_login WHERE id_member_login = ?");
                                $stmt->bind_param("s", $id_member_login);
                                $stmt->execute();
                                $result = $stmt->get_result();
                                $DataMember = $result->fetch_assoc();

                                //Jika Login
                                if (!empty($DataMember['id_member'])) {
                                    $id_member=$DataMember['id_member'];
                                    $datetime_expired=$DataMember['datetime_expired'];
                                    
                                    //Cek Apakah Sessi Login Sudah Berakhir?
                                    if($datetime_expired<$now){
                                        $keterangan = "Sessi Login Sudah Berakhir";
                                    }else{
                                        
                                        //Validasi id_event
                                        $ValidasiEvent=GetDetailData($Conn, 'event', 'id_event', $id_event, 'id_event');
                                        if(empty($ValidasiEvent)){
                                            $keterangan="ID Event Tidak Valid";
                                        }else{
                                            
                                            //Validasi Kategori Event
                                            $ValidasiKategoriEvent=GetDetailData($Conn, 'event_kategori', 'id_event_kategori', $id_event_kategori, 'id_event');
                                            if(empty($ValidasiKategoriEvent)){
                                                $keterangan="ID Kategori Event Tidak Valid";
                                            }else{
                                                
                                                //Validasi Event Dan Kesesuain dengan kategori
                                                if($ValidasiKategoriEvent!==$ValidasiEvent){
                                                    $keterangan="Kategori Event Tidak Sesuai Dengan Event";
                                                }else{
                                                    
                                                    //Validasi Waktu Pendaftaran Event
                                                    $mulai_pendaftaran=GetDetailData($Conn, 'event', 'id_event', $id_event, 'mulai_pendaftaran');
                                                    $selesai_pendaftaran=GetDetailData($Conn, 'event', 'id_event', $id_event, 'selesai_pendaftaran');
                                                    
                                                    if($now<$mulai_pendaftaran){
                                                        $keterangan="Pendaftaran Event Tersebut Belum Dimulai";
                                                    }else{
                                                        if($now>$selesai_pendaftaran){
                                                            $keterangan="Pendaftaran Event Tersebut Sudah Berakhir";
                                                        }else{
                                                            
                                                            $id_member=$DataMember['id_member'];
                                                            $biaya_pendaftaran=GetDetailData($Conn, 'event_kategori', 'id_event_kategori', $id_event_kategori, 'biaya_pendaftaran');
                                                            if(empty($biaya_pendaftaran)){
                                                                $biaya_pendaftaran=0;
                                                            }
                                                            if($biaya_pendaftaran=="0"){
                                                                $status="Lunas";
                                                            }else{
                                                                $status="Pending";
                                                            } 
                                                            $id_event_peserta=GenerateToken(36);
                                                            
                                                            //Validasi Duplikat Data
                                                            $ValidasiDuplikat = 0;
                                                            if(!empty($ValidasiDuplikat)){
                                                                $keterangan="Member Tersebut Sudah Terdaftar Sebelumnya Pada Event Yang Sama";
                                                            }else{
                                                                $keterangan="Proses Tambah event_peserta";

                                                                // Insert data ke database 'event_peserta'
                                                                $query = "INSERT INTO event_peserta (
                                                                    id_event_peserta, 
                                                                    id_event, 
                                                                    id_event_kategori, 
                                                                    id_member, 
                                                                    nama, 
                                                                    email, 
                                                                    biaya_pendaftaran, 
                                                                    datetime, 
                                                                    status
                                                                ) 
                                                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                                                                $stmt = $Conn->prepare($query);
                                                                $stmt->bind_param(
                                                                    "sssssssss", 
                                                                    $id_event_peserta, 
                                                                    $id_event, 
                                                                    $id_event_kategori, 
                                                                    $id_member, 
                                                                    $nama, 
                                                                    $email, 
                                                                    $biaya_pendaftaran, 
                                                                    $now, 
                                                                    $status
                                                                );
                                                                if ($stmt->execute()) {
                                                                    
                                                                    //Jumlah Assesment
                                                                    $jumlah_assesment = count($Tangkap['assesment_form']);

                                                                    //Looping Assesment
                                                                    $validasi_assesment=0;
                                                                    if(!empty($Tangkap['assesment_form'])){
                                                                        $assesment_form=$Tangkap['assesment_form'];

                                                                        foreach ($assesment_form as $assesment_form_list) {

                                                                            $id_event_assesment_form= $assesment_form_list['id_event_assesment_form'];
                                                                            $assesment_value= $assesment_form_list['assesment_value'];

                                                                            $status_assesment=[
                                                                                "status_assesment"=>"Valid",
                                                                                "komentar"=>"",
                                                                            ];
                                                                            $status_assesment_json=json_encode($status_assesment);
                                                                            
                                                                            //Simpan Assesment
                                                                            $qry_assesment = "INSERT INTO event_assesment (id_event_assesment_form, id_event_peserta, assesment_value, status_assesment) 
                                                                            VALUES (?, ?, ?, ?)";
                                                                            $stmt_assesment = $Conn->prepare($qry_assesment);
                                                                            $stmt_assesment->bind_param(
                                                                                "ssss", 
                                                                                $id_event_assesment_form, 
                                                                                $id_event_peserta, 
                                                                                $assesment_value, 
                                                                                $status_assesment_json
                                                                            );
                                                                            if ($stmt_assesment->execute()) {
                                                                                $validasi_assesment=$validasi_assesment+1;
                                                                            }else{
                                                                                $validasi_assesment=$validasi_assesment+0;
                                                                            }

                                                                        }

                                                                        //Jika Semuanya Sudah Diinput
                                                                        if($validasi_assesment==$jumlah_assesment){
                                                                            $keterangan = "success";
                                                                            $code = 200;
                                                                        }else{
                                                                            $keterangan = "Gagal Menyimpan Data Assesment";
                                                                            $code = 201;
                                                                        }
                                                                    }else{
                                                                        $keterangan = "success";
                                                                        $code = 200;
                                                                    }
                                                                } else {
                                                                    $keterangan = "Terjadi kesalahan saat menyimpan ke database";
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    $keterangan = "Kombinasi Password Dan Email Tidak Valid";
                                }
                            } else {
                                $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                            }
                        } else {
                            $keterangan = "X-Token Yang Digunakan Tidak Valid";
                        }
                        
                        $stmt->close();
                    }
                }
            }
        } catch (Exception $e) {
            $keterangan = "Terjadi kesalahan sistem: " . $e->getMessage();
            $code = 500;
        }
    }

    // Menyiapkan respons
    $response = [
        "message" => $keterangan,
        "code" => $code,
    ];
    $Array = [
        "response" => $response,
        "metadata" => $metadata ?? []
    ];

    // Kirim JSON response
    header('Expires: ' . gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header('Content-Type: application/json');
    header('Pragma: no-cache');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Credentials: true');
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, x-token, token");
    echo json_encode($Array, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit();
?>
