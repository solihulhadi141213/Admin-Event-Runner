<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Pembatalan Pendaftaran Event";

    // Default response
    $code = 201;
    $keterangan = "Terjadi kesalahan";
    $metadata = [];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan POST";
    } else {
        try {
            $headers = getallheaders();

            // Validasi x-token
            if (empty($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
            } else {
                $xtoken = validateAndSanitizeInput($headers['x-token']);

                // Ambil body (json)
                $raw = file_get_contents('php://input');
                $Tangkap = json_decode($raw, true);

                if (empty($Tangkap['id_member_login'])) {
                    $keterangan = "ID Member Login Tidak Boleh Kosong";
                } elseif (empty($Tangkap['kode_transaksi'])) {
                    $keterangan = "Kode Transaksi Tidak Boleh Kosong";
                } else {
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $kode_transaksi = validateAndSanitizeInput($Tangkap['kode_transaksi']);

                    // Validasi token
                    $stmt = $Conn->prepare("SELECT * FROM api_session WHERE xtoken = ?");
                    $stmt->bind_param("s", $xtoken);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $DataValidasiToken = $result->fetch_assoc();
                    $stmt->close();

                    if ($DataValidasiToken) {
                        $datetime_creat = $DataValidasiToken['datetime_creat'];
                        $datetime_expired = $DataValidasiToken['datetime_expired'];

                        if ($now >= $datetime_creat && $now <= $datetime_expired) {
                            $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                            $title_api_key = GetDetailData($Conn, 'setting_api_key', 'id_setting_api_key', $id_setting_api_key, 'title_api_key');

                            // Validasi member_login
                            $stmt = $Conn->prepare("SELECT * FROM member_login WHERE id_member_login = ?");
                            $stmt->bind_param("s", $id_member_login);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            $DataMember = $result->fetch_assoc();
                            $stmt->close();

                            if (empty($DataMember['id_member'])) {
                                $keterangan = "Sesi Login Tidak Ditemukan";
                            } else {
                                $id_member = $DataMember['id_member'];

                                // Hapus transaksi
                                $stmt = $Conn->prepare("DELETE FROM transaksi WHERE kode_transaksi = ?");
                                $stmt->bind_param("s", $kode_transaksi);
                                if ($stmt->execute()) {
                                    $stmt->close();

                                    // Kosongkan kode_transaksi di event_peserta
                                    $kode_transaksi_baru = "";
                                    $stmt = $Conn->prepare("UPDATE event_peserta SET kode_transaksi = ? WHERE kode_transaksi = ?");
                                    $stmt->bind_param("ss", $kode_transaksi_baru, $kode_transaksi);
                                    if ($stmt->execute()) {
                                        $stmt->close();

                                        $metadata = [
                                            "id_member_login" => $id_member_login,
                                            "id_member" => $id_member
                                        ];

                                        // Simpan log API
                                        $SimpanLog = insertLogApi($Conn, $id_setting_api_key, $title_api_key, $service_name, 200, "success", $now);
                                        if ($SimpanLog !== "Success") {
                                            $keterangan = "Gagal Menyimpan Log Service";
                                            $code = 201;
                                        } else {
                                            $keterangan = "success";
                                            $code = 200;
                                        }
                                    } else {
                                        $keterangan = "Gagal update event_peserta";
                                    }
                                } else {
                                    $keterangan = "Gagal menghapus transaksi";
                                }
                            }
                        } else {
                            $keterangan = "X-Token Yang Digunakan Tidak Valid";
                        }
                    } else {
                        $keterangan = "Token tidak ditemukan";
                    }
                }
            }
        } catch (Exception $e) {
            $keterangan = "Terjadi kesalahan sistem: " . $e->getMessage();
            $code = 500;
        }
    }

    // Response
    $response = [
        "message" => $keterangan,
        "code" => $code,
    ];

    $Array = [
        "response" => $response,
        "metadata" => $metadata
    ];

    // Header response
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