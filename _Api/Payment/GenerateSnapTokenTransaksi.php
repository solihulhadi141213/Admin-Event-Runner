<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";
    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Generate Snap Token Pembelian";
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
                } else if (!isset($Tangkap['kode_transaksi'])) {
                    $keterangan = "Kode Transaksi Tidak Boleh Kosong";
                } else {
                    // Buat Variabel
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $email = validateAndSanitizeInput($Tangkap['email']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $kode_transaksi = validateAndSanitizeInput($Tangkap['kode_transaksi']);

                    // Validasi Tipe Dan Karakter Data
                    if (strlen($Tangkap['id_member_login']) > 36) {
                        $ValidasiJumlahKarakter = 'ID Login Tidak Valid Karena Terlalu Panjang';
                    } else if (strlen($Tangkap['kode_transaksi']) > 36) {
                        $ValidasiJumlahKarakter = 'Kode Transaksi Tidak Valid Karena Terlalu Panjang';
                    } else {
                        $ValidasiJumlahKarakter = 'Valid';
                    }

                    if ($ValidasiJumlahKarakter !== "Valid") {
                        $keterangan = $ValidasiJumlahKarakter;
                    } else {
                        // Validasi x-token menggunakan prepared statements
                        $stmtToken = $Conn->prepare("SELECT * FROM api_session WHERE xtoken = ?");
                        $stmtToken->bind_param("s", $xtoken);
                        $stmtToken->execute();
                        $resultToken = $stmtToken->get_result();
                        $DataValidasiToken = $resultToken->fetch_assoc();
                        $stmtToken->close();

                        if ($DataValidasiToken) {
                            $datetime_creat = $DataValidasiToken['datetime_creat'];
                            $datetime_expired = $DataValidasiToken['datetime_expired'];

                            // Cek Token Apakah Masih Berlaku
                            if ($now >= $datetime_creat && $now <= $datetime_expired) {
                                $id_api_session = $DataValidasiToken['id_api_session'];
                                $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                                $title_api_key = GetDetailData($Conn, 'setting_api_key', 'id_setting_api_key', $id_setting_api_key, 'title_api_key');

                                // Validasi id_member_login
                                $stmtMember = $Conn->prepare("SELECT * FROM member_login WHERE id_member_login = ?");
                                $stmtMember->bind_param("s", $id_member_login);
                                $stmtMember->execute();
                                $resultMember = $stmtMember->get_result();
                                $DataMember = $resultMember->fetch_assoc();
                                $stmtMember->close();

                                if (!empty($DataMember['id_member'])) {
                                    $id_member = $DataMember['id_member'];
                                    $datetime_expired = $DataMember['datetime_expired'];
                                    // Cek Apakah Sessi Login Sudah Berakhir?
                                    if ($datetime_expired < $now) {
                                        $keterangan = "Sessi Login Sudah Berakhir";
                                    } else {
                                        // Validasi & ambil data transaksi dalam 1 query
                                        // (menggantikan 7x GetDetailData pada tabel transaksi)
                                        $stmtTrx = $Conn->prepare(
                                            "SELECT kode_transaksi, id_member, raw_member, jumlah, datetime, status
                                             FROM transaksi WHERE kode_transaksi = ?"
                                        );
                                        $stmtTrx->bind_param("s", $kode_transaksi);
                                        $stmtTrx->execute();
                                        $resultTrx = $stmtTrx->get_result();
                                        $DataTransaksi = $resultTrx->fetch_assoc();
                                        $stmtTrx->close();

                                        if (empty($DataTransaksi)) {
                                            $keterangan = "Kode Transaksi Event Tidak Valid";
                                        } else {
                                            $id_member = $DataTransaksi['id_member'];
                                            $raw_member = $DataTransaksi['raw_member'];
                                            $jumlah = $DataTransaksi['jumlah'];
                                            $datetime = $DataTransaksi['datetime'];
                                            $status = $DataTransaksi['status'];

                                            if (empty($jumlah)) {
                                                $keterangan = "Tidak ada jumlah uang yang harus dibayar";
                                            } else {
                                                // Buka Raw Member
                                                $array = json_decode($raw_member, true);
                                                $nama = $array['nama'] ?? '';
                                                $email = $array['email'] ?? '';
                                                $kontak = $array['kontak'] ?? '';
                                                $id_member = $array['id_member'] ?? '';
                                                $last_name = $array['last_name'] ?? '';
                                                $first_name = $array['first_name'] ?? '';

                                                // Ambil semua setting_payment dalam 1 query
                                                // (menggantikan 8x GetDetailData pada tabel setting_payment)
                                                $stmtPayment = $Conn->prepare(
                                                    "SELECT api_key, server_key, production, api_payment_url,
                                                            urll_call_back, id_marchant, client_key, snap_url,
                                                            aktif_payment_gateway
                                                     FROM setting_payment WHERE id_setting_payment = ?"
                                                );
                                                $paymentId = '1';
                                                $stmtPayment->bind_param("s", $paymentId);
                                                $stmtPayment->execute();
                                                $resultPayment = $stmtPayment->get_result();
                                                $DataPayment = $resultPayment->fetch_assoc();
                                                $stmtPayment->close();

                                                $api_key = $DataPayment['api_key'] ?? '';
                                                $server_key = $DataPayment['server_key'] ?? '';
                                                $production = $DataPayment['production'] ?? '';
                                                $api_payment_url = $DataPayment['api_payment_url'] ?? '';
                                                $urll_call_back = $DataPayment['urll_call_back'] ?? '';
                                                $id_marchant = $DataPayment['id_marchant'] ?? '';
                                                $client_key = $DataPayment['client_key'] ?? '';
                                                $snap_url = $DataPayment['snap_url'] ?? '';
                                                $aktif_payment_gateway = $DataPayment['aktif_payment_gateway'] ?? '';

                                                // Buat Snap Token
                                                $order_id = GenerateToken(32);
                                                // Set header
                                                $curlHeaders = [
                                                    'Content-Type: Application/x-www-form-urlencoded',
                                                ];
                                                // Array data untuk dikirim via CURL
                                                $order = [
                                                    "order_id" => $order_id,
                                                    "gross_amount" => $jumlah,
                                                    "first_name" => $first_name,
                                                    "last_name" => $last_name,
                                                    "email" => $email,
                                                    "phone" => $kontak,
                                                    "kode_transaksi" => $kode_transaksi,
                                                ];
                                                $arr = [
                                                    "api_key" => $api_key,
                                                    "order" => $order
                                                ];
                                                $json = json_encode($arr);

                                                // CURL init
                                                $curl = curl_init();
                                                curl_setopt($curl, CURLOPT_URL, "$api_payment_url/GenerateSnapToken.php");
                                                curl_setopt($curl, CURLOPT_HTTPHEADER, $curlHeaders);
                                                curl_setopt($curl, CURLOPT_TIMEOUT, 10);
                                                curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
                                                curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
                                                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
                                                curl_setopt($curl, CURLOPT_POSTFIELDS, $json);
                                                curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
                                                // Eksekusi CURL dan cek error
                                                $response_curl = curl_exec($curl);
                                                if ($response_curl === false) {
                                                    $response_service = 'CURL Error: ' . curl_error($curl);
                                                } else {
                                                    $data = json_decode($response_curl, true);
                                                    if (json_last_error() === JSON_ERROR_NONE) {
                                                        $code_service = $data["code"] ?? '';
                                                        if ($code_service == "200") {
                                                            $response_service = 'success';
                                                            $snap_token = $data["token"];
                                                        } else {
                                                            $response_service = 'Snap Token Gagal Dibuat! Kode: ' . $code_service;
                                                        }
                                                    } else {
                                                        $response_service = 'Error pada decoding JSON: ' . $response_curl . ' ' . json_last_error_msg();
                                                    }
                                                }
                                                // PHP 8.5: curl_close() sudah deprecated & tidak diperlukan
                                                // Resource curl otomatis dibersihkan saat variabel keluar dari scope
                                                unset($curl);

                                                // Apabila Response Gagal
                                                if ($response_service !== "success") {
                                                    $keterangan = $response_service;
                                                } else {
                                                    $status = "Pending";
                                                    // Simpan Ke dalam Transaksi Payment
                                                    $stmtInsert = $Conn->prepare(
                                                        "INSERT INTO transaksi_payment (
                                                            kode_transaksi, order_id, snap_token, datetime, status
                                                        ) VALUES (?, ?, ?, ?, ?)"
                                                    );
                                                    $stmtInsert->bind_param(
                                                        "sssss",
                                                        $kode_transaksi,
                                                        $order_id,
                                                        $snap_token,
                                                        $now,
                                                        $status
                                                    );
                                                    if ($stmtInsert->execute()) {
                                                        $metadata = [
                                                            "kode_transaksi" => $kode_transaksi,
                                                            "order_id" => $order_id,
                                                            "snap_token" => $snap_token,
                                                            "datetime" => $now,
                                                            "status" => $status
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
                                                    } else {
                                                        $keterangan = "Terjadi kesalahan pada saat menyimpan data pembayaran";
                                                        $code = 201;
                                                    }
                                                    $stmtInsert->close();
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    $keterangan = "Sesi Login Tidak Valid";
                                }
                            } else {
                                $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                            }
                        } else {
                            $keterangan = "X-Token Yang Digunakan Tidak Valid";
                        }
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
