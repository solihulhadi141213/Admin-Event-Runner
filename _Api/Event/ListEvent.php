<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "List Event";

    // Setting default response
    $code = 201;
    $keterangan = "Terjadi kesalahan";
    $metadata = [];

    // Validasi Metode Pengiriman Data
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan GET";
    } else {
        try {
            $headers = getallheaders();

            if (!isset($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
            } else {
                $xtoken = validateAndSanitizeInput($headers['x-token']);

                // Validasi x-token dan ambil title_api_key inline
                $stmt = $Conn->prepare(
                    "SELECT a.id_api_session, a.id_setting_api_key, a.datetime_creat, a.datetime_expired, s.title_api_key
                     FROM api_session a
                     LEFT JOIN setting_api_key s ON a.id_setting_api_key = s.id_setting_api_key
                     WHERE a.xtoken = ?
                     LIMIT 1"
                );
                $stmt->bind_param("s", $xtoken);
                $stmt->execute();
                $DataValidasiToken = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($DataValidasiToken) {
                    $datetime_creat = $DataValidasiToken['datetime_creat'];
                    $datetime_expired = $DataValidasiToken['datetime_expired'];

                    if ($now >= $datetime_creat && $now <= $datetime_expired) {
                        $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                        $title_api_key = $DataValidasiToken['title_api_key'] ?? '';

                        // Mengambil Data Event menggunakan prepared statement
                        $QryEvent = $Conn->prepare(
                            "SELECT id_event, tanggal_mulai, tanggal_selesai, mulai_pendaftaran, selesai_pendaftaran, nama_event, keterangan
                             FROM event
                             WHERE tanggal_selesai >= ?
                             ORDER BY id_event DESC"
                        );
                        $QryEvent->bind_param("s", $now);
                        $QryEvent->execute();
                        $resultEvent = $QryEvent->get_result();

                        while ($DataEvent = $resultEvent->fetch_assoc()) {
                            $metadata[] = [
                                "id_event" => $DataEvent['id_event'] ?? null,
                                "tanggal_mulai" => $DataEvent['tanggal_mulai'] ?? null,
                                "tanggal_selesai" => $DataEvent['tanggal_selesai'] ?? null,
                                "mulai_pendaftaran" => $DataEvent['mulai_pendaftaran'] ?? null,
                                "selesai_pendaftaran" => $DataEvent['selesai_pendaftaran'] ?? null,
                                "nama_event" => $DataEvent['nama_event'] ?? null,
                                "keterangan" => $DataEvent['keterangan'] ?? null
                            ];
                        }
                        $QryEvent->close();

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
                        $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                    }
                } else {
                    $keterangan = "X-Token Yang Digunakan Tidak Valid";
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
