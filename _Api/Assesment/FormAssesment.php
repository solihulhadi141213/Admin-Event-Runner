<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Form Assesment Event";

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
            } elseif (!isset($_GET['id'])) {
                $keterangan = "ID Event Tidak Boleh Kosong!";
            } else {
                $xtoken = validateAndSanitizeInput($headers['x-token']);
                $id_event = validateAndSanitizeInput($_GET['id']);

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

                        // Validasi id_event menggunakan prepared statement
                        $stmtEvent = $Conn->prepare("SELECT id_event FROM event WHERE id_event = ? LIMIT 1");
                        $stmtEvent->bind_param("s", $id_event);
                        $stmtEvent->execute();
                        $DataEvent = $stmtEvent->get_result()->fetch_assoc();
                        $stmtEvent->close();

                        if (empty($DataEvent['id_event'])) {
                            $keterangan = "ID Event Tidak Valid";
                        } else {
                            // Ambil Form Assesment menggunakan prepared statement
                            $QryFormAssesment = $Conn->prepare(
                                "SELECT id_event_assesment_form, form_name, form_type, mandatori, alternatif, komentar
                                 FROM event_assesment_form
                                 WHERE id_event = ?
                                 ORDER BY form_name ASC"
                            );
                            $QryFormAssesment->bind_param("s", $id_event);
                            $QryFormAssesment->execute();
                            $ResultFormAssesment = $QryFormAssesment->get_result();

                            while ($DataFormAssesment = $ResultFormAssesment->fetch_assoc()) {
                                $alternatif = $DataFormAssesment['alternatif'];
                                if (!empty($alternatif)) {
                                    $alternatif = json_decode($alternatif, true);
                                }
                                $metadata[] = [
                                    "id_event_assesment_form" => $DataFormAssesment['id_event_assesment_form'],
                                    "form_name" => $DataFormAssesment['form_name'],
                                    "form_type" => $DataFormAssesment['form_type'],
                                    "mandatori" => $DataFormAssesment['mandatori'],
                                    "alternatif" => $alternatif,
                                    "komentar" => $DataFormAssesment['komentar']
                                ];
                            }
                            $QryFormAssesment->close();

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
