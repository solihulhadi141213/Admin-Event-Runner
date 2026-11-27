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
                if (!isset($Tangkap['id_member_login'])) {
                    $keterangan = "ID member Login Tidak Boleh Kosong";
                } else if (!isset($Tangkap['id_event'])) {
                    $keterangan = "ID Event Tidak Boleh Kosong";
                } else {
                    // Buat Variabel
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                        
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
                            
                            // Validasi id_member_login
                            $stmt = $Conn->prepare("SELECT * FROM member_login WHERE id_member_login = ?");
                            $stmt->bind_param("s", $id_member_login);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $DataMember = $result->fetch_assoc();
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

                                        $kode_transaksi=GenerateToken(36);
                                        $order_id=GenerateToken('36');
                                        
                                        //Buka nama member
                                        $nama=GetDetailData($Conn,'member','id_member',$id_member,'nama');
                                        $explode=explode(' ',$nama);
                                        $first_name=$explode[0];
                                        $last_name=$explode[1];
                                        
                                        //Kontak
                                        $kontak=GetDetailData($Conn,'member','id_member',$id_member,'kontak');
                                        $email=GetDetailData($Conn,'member','id_member',$id_member,'email');
                                        
                                        //Hitung biaya pendaftaran
                                        $subtotal=0;
                                        $query = mysqli_query($Conn, "SELECT*FROM event_peserta WHERE id_event='$id_event' AND id_member='$id_member'");
                                        while ($data = mysqli_fetch_array($query)) {
                                            $biaya_pendaftaran= $data['biaya_pendaftaran'];
                                            $subtotal=$subtotal+$biaya_pendaftaran;
                                        }
                                        //Buka Pengaturan Transaksi
                                        $ppn_pph_pendaftaran=GetDetailData($Conn,'setting_transaksi','kategori ','Pendaftaran','ppn_pph');
                                        $biaya_layanan_pendaftaran=GetDetailData($Conn,'setting_transaksi','kategori ','Pendaftaran','biaya_layanan');
                                        $biaya_lainnya_pendaftaran=GetDetailData($Conn,'setting_transaksi','kategori ','Pendaftaran','biaya_lainnya');
                                        $potongan_lainnya_pendaftaran=GetDetailData($Conn,'setting_transaksi','kategori ','Pendaftaran','potongan_lainnya');
                                        
                                        //hitung rp_ppn
                                        if(empty($ppn_pph_pendaftaran)){
                                            $rp_ppn=0;
                                        }else{
                                            if(!empty($subtotal)){
                                                $rp_ppn=($ppn_pph_pendaftaran/100)*$subtotal;
                                                $rp_ppn=round($rp_ppn);
                                            }else{
                                                $rp_ppn=0;
                                            }
                                        }

                                        // Inisialisasi total dan JSON list
                                        $total_biaya = 0;
                                        $total_potongan = 0;
                                        $json_biaya = [];
                                        $json_potongan = [];

                                        //Hitung biaya lainnya
                                         if(!empty($biaya_lainnya_pendaftaran)){
                                            $biaya_lainnya_pendaftaran_arry=json_decode($biaya_lainnya_pendaftaran, true);
                                            if(!empty(count($biaya_lainnya_pendaftaran_arry))){
                                                foreach ($biaya_lainnya_pendaftaran_arry as $biaya_lainnya_pendaftaran_list) {
                                                    $nama_biaya=$biaya_lainnya_pendaftaran_list['nama_biaya'];
                                                    $nominal_biaya=$biaya_lainnya_pendaftaran_list['nominal_biaya'];
                                                    $total_biaya += $nominal_biaya;
                                                    $json_biaya[] = [
                                                        'nama_biaya' => $nama_biaya,
                                                        'nominal_biaya' => $nominal_biaya,
                                                    ];
                                                }
                                            }
                                        }
                                        
                                        //Hitung potongan
                                        if(!empty($potongan_lainnya_pendaftaran)){
                                            $potongan_lainnya_pendaftaran_arry=json_decode($potongan_lainnya_pendaftaran, true);
                                            if(!empty(count($potongan_lainnya_pendaftaran_arry))){
                                                foreach ($potongan_lainnya_pendaftaran_arry as $potongan_lainnya_pendaftaran_list) {
                                                    $nama_potongan=$potongan_lainnya_pendaftaran_list['nama_potongan'];
                                                    $nominal_potongan=$potongan_lainnya_pendaftaran_list['nominal_potongan'];
                                                    $total_potongan += $nominal_potongan;
                                                    $json_potongan[] = [
                                                        'nama_potongan' => $nama_potongan,
                                                        'nominal_potongan' => $nominal_potongan,
                                                    ];
                                                }
                                            }
                                        }


                                        $json_biaya = json_encode($json_biaya);
                                        $json_potongan = json_encode($json_potongan);
                                        $kategori="Pendaftaran";
                                        $status="Pending";

                                        //Membuat Raw Member
                                        $raw_member = [
                                            "id_member" => $id_member,
                                            "nama" => $nama,
                                            "first_name" => $first_name,
                                            "last_name" => $last_name,
                                            "email" => $email,
                                            "kontak" => $kontak
                                        ];
                                        $raw_member=json_encode($raw_member, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                                        $jumlah_total_transaksi=($subtotal+$rp_ppn+$biaya_layanan_pendaftaran+$total_biaya)-$total_potongan;
                                        $ongkir=0;
                                        
                                        // Insert data ke database
                                        $query = "INSERT INTO transaksi (
                                            kode_transaksi, 
                                            id_member, 
                                            raw_member, 
                                            kategori, 
                                            datetime, 
                                            tagihan, 
                                            ongkir, 
                                            ppn_pph, 
                                            biaya_layanan, 
                                            biaya_lainnya, 
                                            potongan_lainnya, 
                                            jumlah, 
                                            status
                                        ) VALUES (?, ?, ?,  ?, ?, ?,  ?, ?, ?, ?, ?, ?, ?)";
                                        $stmt = $Conn->prepare($query);
                                        $stmt->bind_param(
                                            "sssssssssssss", 
                                            $kode_transaksi, 
                                            $id_member, 
                                            $raw_member, 
                                            $kategori, 
                                            $now, 
                                            $subtotal, 
                                            $ongkir, 
                                            $rp_ppn, 
                                            $biaya_layanan_pendaftaran, 
                                            $json_biaya, 
                                            $json_potongan, 
                                            $jumlah_total_transaksi, 
                                            $status
                                        );
                                        if ($stmt->execute()) {

                                            //Melakukan Update Ke Semua Data event_peserta berdasarkan id_member dan id_event
                                            $sql_update_event_peserta = "UPDATE event_peserta SET kode_transaksi = ? WHERE id_event = ? AND id_member = ?";
                                            // Menyiapkan statement
                                            $stmt_update_event_peserta = $Conn->prepare($sql_update_event_peserta);
                                            $stmt_update_event_peserta->bind_param('sss', $kode_transaksi, $id_event, $id_member);
                                            // Eksekusi statement dan cek apakah berhasil
                                            if ($stmt_update_event_peserta->execute()) {
                                                $validasi_proses="Valid";
                                            }else{
                                                $validasi_proses="Terjadi Kesalahan Pada Saat Update Data Ke Transaksi Pada Database Peserta";
                                            }

                                        }else{
                                            $validasi_proses="Terjadi Kesalahan Pada Saat Insert Data Transaksi";
                                        }
                                        
                                        if($validasi_proses=="Valid"){
                                            $keterangan = "success";
                                            $code = 200;
                                        }else{
                                            $keterangan =  $validasi_proses;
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
