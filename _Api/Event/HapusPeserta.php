<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Pembatalan Pendaftaran Event";

    // Setting default response
    $code = 201;
    $keterangan = "Terjadi kesalahan";
    $metadata = [];

    // Validasi Metode Pengiriman Data
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan POST";
    } else {
        try {
            $headers = getallheaders();

            if (!isset($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
            } else {
                $raw = file_get_contents('php://input');
                $Tangkap = json_decode($raw, true);

                if (!isset($Tangkap['id_event_peserta'])) {
                    $keterangan = "Email Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_member_login'])) {
                    $keterangan = "ID Member Login Tidak Boleh Kosong";
                } else {
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $id_event_peserta = validateAndSanitizeInput($Tangkap['id_event_peserta']);

                    // Validasi x-token menggunakan prepared statement
                    $stmt = $Conn->prepare("SELECT id_api_session, id_setting_api_key, datetime_creat, datetime_expired FROM api_session WHERE xtoken = ? LIMIT 1");
                    $stmt->bind_param("s", $xtoken);
                    $stmt->execute();
                    $DataValidasiToken = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($DataValidasiToken) {
                        $datetime_creat = $DataValidasiToken['datetime_creat'];
                        $datetime_expired = $DataValidasiToken['datetime_expired'];

                        if ($now >= $datetime_creat && $now <= $datetime_expired) {
                            // Validasi member_login
                            $stmtLogin = $Conn->prepare("SELECT id_member, datetime_expired FROM member_login WHERE id_member_login = ? LIMIT 1");
                            $stmtLogin->bind_param("s", $id_member_login);
                            $stmtLogin->execute();
                            $DataMember = $stmtLogin->get_result()->fetch_assoc();
                            $stmtLogin->close();

                            if (!empty($DataMember['id_member'])) {
                                $id_member = $DataMember['id_member'];
                                $datetime_expired = $DataMember['datetime_expired'];

                                if ($datetime_expired < $now) {
                                    $keterangan = "Sessi Login Sudah Berakhir";
                                } else {
                                    // Hapus peserta hanya jika id_event_peserta & id_member sesuai (prepared statement)
                                    $stmtDelete = $Conn->prepare("DELETE FROM event_peserta WHERE id_event_peserta = ? AND id_member = ?");
                                    $stmtDelete->bind_param("ss", $id_event_peserta, $id_member);
                                    $stmtDelete->execute();
                                    $affectedRows = $stmtDelete->affected_rows;
                                    $stmtDelete->close();

                                    if ($affectedRows <= 0) {
                                        $keterangan = "ID Peserta Event Yang Anda Gunakan Tidak Valid";
                                    } else {
                                        $keterangan = "success";
                                        $code = 200;
                                    }
                                }
                            } else {
                                $keterangan = "Sessi Login Tidak Ditemukan";
                            }
                        } else {
                            $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                        }
                    } else {
                        $keterangan = "X-Token Yang Digunakan Tidak Valid";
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
