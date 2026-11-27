<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "List Event";

    // Default response
    $code = 201;
    $keterangan = "Terjadi kesalahan";
    $metadata = [];

    // Validasi Metode Pengiriman Data
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan POST";
        $code = 405; // Method Not Allowed
    } else {
        try {
            // Tangkap Header
            $headers = getallheaders();
            
            // Validasi x-token tidak boleh kosong
            if (!isset($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
                $code = 400; // Bad Request
            } else {
                $xtoken = validateAndSanitizeInput($headers['x-token']);
                
                // Prepared Statement untuk Validasi x-token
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
                        
                        // Tangkap dan decode data
                        $raw = file_get_contents('php://input');
                        $Tangkap = json_decode($raw, true);

                        // Validasi id_event
                        if (empty($Tangkap['id_event'])) {
                            $keterangan = "ID Event Tidak Boleh Kosong";
                            $code = 400; // Bad Request
                        } else {
                            
                            // Validasi email
                            if (empty($Tangkap['email'])) {
                                $keterangan = "Email Member Tidak Boleh Kosong";
                                $code = 400; // Bad Request
                            } else {
                                // Validasi id_member
                                if (empty($Tangkap['id_member_login'])) {
                                    $keterangan = "ID Member Tidak Boleh Kosong";
                                    $code = 400; // Bad Request
                                } else {
                            
                                    //Buatkan Variabelnya
                                    $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                                    $email = validateAndSanitizeInput($Tangkap['email']);
                                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);

                                    //Validasi email Dan id_member_login
                                    $stmt = $Conn->prepare("SELECT * FROM member_login WHERE id_member_login = ?");
                                    $stmt->bind_param("s", $id_member_login);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $DataMember = $result->fetch_assoc();
                                    if (!empty($DataMember['id_member'])) {

                                        //uka id_member
                                        $id_member=$DataMember['id_member'];
                                        $datetime_expired=$DataMember['datetime_expired'];
                                        
                                        //Cek Apakah Sessi Login Sudah Berakhir?
                                        if($datetime_expired<$now){
                                            $keterangan = "Sessi Login Sudah Berakhir";
                                        }else{
                                            //Buka Email Di Database
                                            $email_member=GetDetailData($Conn, 'member', 'id_member', $id_member, 'email');
                                            //Cek Apakah Email Sesuai
                                            if($email_member!==$email){
                                                $keterangan = "Email dengan ID Login Tidak Sesuai";
                                            }else{

                                                //Buka Data Peserta Event
                                                $QryPeserta = $Conn->prepare("SELECT * FROM event_peserta WHERE id_event=? AND id_member=? ORDER BY datetime DESC");
                                                $QryPeserta->bind_param("ss", $id_event, $id_member);
                                                $QryPeserta->execute();
                                                $ResultPeserta = $QryPeserta->get_result();
                                                $list_peserta=[];
                                                while ($DataPeserta = $ResultPeserta->fetch_assoc()) {
                                                    $id_event_peserta=$DataPeserta['id_event_peserta'] ?? "";
                                                    $kode_transaksi=$DataPeserta['kode_transaksi'] ?? "";
                                                    $id_event_kategori=$DataPeserta['id_event_kategori'];
                                                    $kategori=GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'kategori');


                                                    //Menampilkan assesment
                                                    $QryAssesment = $Conn->prepare("SELECT * FROM event_assesment WHERE id_event_peserta=?");
                                                    $QryAssesment->bind_param("s", $id_event_peserta);
                                                    $QryAssesment->execute();
                                                    $ResultAssesment = $QryAssesment->get_result();
                                                    $list_assesment=[];
                                                    while ($DataAssesment = $ResultAssesment->fetch_assoc()) {
                                                        $id_event_assesment_form=$DataAssesment['id_event_assesment_form'];
                                                        $assesment_value=$DataAssesment['assesment_value'];
                                                        $form_name=GetDetailData($Conn,'event_assesment_form ','id_event_assesment_form',$id_event_assesment_form,'form_name');
                                                        $list_assesment[]=[
                                                            "id_event_assesment_form"=>$id_event_assesment_form,
                                                            "form_name"=>$form_name,
                                                            "assesment_value"=>$assesment_value,
                                                        ];
                                                    }


                                                    // Add to array
                                                    $list_peserta[] = [
                                                        "id_event_peserta" => $DataPeserta['id_event_peserta'] ?? null,
                                                        "id_event" => $DataPeserta['id_event'] ?? null,
                                                        "id_event_kategori" => $DataPeserta['id_event_kategori'] ?? null,
                                                        "kategori" => $kategori,
                                                        "id_member" => $DataPeserta['id_member'] ?? null,
                                                        "kode_transaksi" => $DataPeserta['kode_transaksi'] ?? null,
                                                        "nama" => $DataPeserta['nama'] ?? null,
                                                        "email" => $DataPeserta['email'] ?? null,
                                                        "biaya_pendaftaran" => $DataPeserta['biaya_pendaftaran'] ?? null,
                                                        "datetime" => $DataPeserta['datetime'] ?? null,
                                                        "status" => $DataPeserta['status'] ?? null,
                                                        "list_assesment" => $list_assesment
                                                    ];
                                                }

                                                //Buka Data Transaksi
                                                 $detail_transaksi=[];
                                                if(!empty($kode_transaksi)){
                                                    $datetime_transaksi=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'datetime');
                                                    $tagihan=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'tagihan');
                                                    $ppn_pph=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'ppn_pph');
                                                    $biaya_layanan=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'biaya_layanan');
                                                    $potongan_lainnya=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'potongan_lainnya');
                                                    $jumlah=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'jumlah');
                                                    $status=GetDetailData($Conn, 'transaksi ', 'kode_transaksi', $kode_transaksi, 'status');
                                                    
                                                    $detail_transaksi=[
                                                        "kode_transaksi"=>$kode_transaksi,
                                                        "datetime"=>$datetime_transaksi,
                                                        "tagihan"=>$tagihan,
                                                        "ppn_pph"=>$ppn_pph,
                                                        "biaya_layanan"=>$biaya_layanan,
                                                        "potongan_lainnya"=>$potongan_lainnya,
                                                        "jumlah"=>$jumlah,
                                                        "status"=>$status,
                                                    ];
                                                }

                                                $metadata=[
                                                    "list_peserta"=>$list_peserta,
                                                    "detail_transaksi"=>$detail_transaksi
                                                ];

                                                // Menyimpan Log
                                                $SimpanLog = insertLogApi($Conn, $id_setting_api_key, $title_api_key, $service_name, 200, "success", $now);
                                                if ($SimpanLog !== "Success") {
                                                    $keterangan = "Gagal Menyimpan Log Service";
                                                    $code = 201;
                                                } else {
                                                    $keterangan = "success";
                                                    $code = 200;
                                                }
                                            }
                                        }
                                    }else{
                                        $keterangan = "Sessi Login Tidak Ditemukan";
                                    }
                                }
                            }
                        }
                    } else {
                        $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                        $code = 401; // Unauthorized
                    }
                } else {
                    $keterangan = "X-Token Yang Digunakan Tidak Valid";
                    $code = 401; // Unauthorized
                }
                
                $stmt->close();
            }
        } catch (Exception $e) {
            $keterangan = "Terjadi kesalahan sistem: " . $e->getMessage();
            $code = 500; // Internal Server Error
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
