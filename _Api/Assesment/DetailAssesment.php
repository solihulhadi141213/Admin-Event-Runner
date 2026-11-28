<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Detail Assesment";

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

                if (!isset($Tangkap['id_event_assesment_form'])) {
                    $keterangan = "ID Assesment Form Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_event_peserta'])) {
                    $keterangan = "ID Peserta Event Tidak Boleh Kosong";
                } else {
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $id_event_assesment_form = validateAndSanitizeInput($Tangkap['id_event_assesment_form']);
                    $id_event_peserta = validateAndSanitizeInput($Tangkap['id_event_peserta']);

                    if (strlen((string)$Tangkap['id_event_assesment_form']) > 36) {
                        $keterangan = 'ID Assesment Form Tidak Valid Karena Terlalu Panjang';
                    } elseif (strlen((string)$Tangkap['id_event_peserta']) > 36) {
                        $keterangan = 'ID Peserta Tidak Valid Karena Terlalu Panjang';
                    } else {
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
                                // Validasi id_event_assesment_form & ambil form_type dalam 1 query
                                $stmtForm = $Conn->prepare("SELECT id_event_assesment_form, form_type FROM event_assesment_form WHERE id_event_assesment_form = ? LIMIT 1");
                                $stmtForm->bind_param("s", $id_event_assesment_form);
                                $stmtForm->execute();
                                $DataForm = $stmtForm->get_result()->fetch_assoc();
                                $stmtForm->close();

                                if (empty($DataForm['id_event_assesment_form'])) {
                                    $keterangan = "ID Form Tidak Valid";
                                } else {
                                    // Validasi peserta
                                    $stmtPeserta = $Conn->prepare("SELECT id_event_peserta FROM event_peserta WHERE id_event_peserta = ? LIMIT 1");
                                    $stmtPeserta->bind_param("s", $id_event_peserta);
                                    $stmtPeserta->execute();
                                    $DataPeserta = $stmtPeserta->get_result()->fetch_assoc();
                                    $stmtPeserta->close();

                                    if (empty($DataPeserta['id_event_peserta'])) {
                                        $keterangan = "ID Peserta Tidak Valid";
                                    } else {
                                        // Buka detail assesment
                                        $QryEventAssesment = $Conn->prepare(
                                            "SELECT assesment_value, status_assesment
                                             FROM event_assesment
                                             WHERE id_event_peserta = ? AND id_event_assesment_form = ?
                                             LIMIT 1"
                                        );
                                        if ($QryEventAssesment === false) {
                                            $keterangan = "Terjadi Kesalahan Pada Saat Membuka Event Assesment";
                                        } else {
                                            $QryEventAssesment->bind_param("ss", $id_event_peserta, $id_event_assesment_form);
                                            if (!$QryEventAssesment->execute()) {
                                                $keterangan = "Terjadi Kesalahan Pada Saat Membuka ID Dari Database";
                                                $QryEventAssesment->close();
                                            } else {
                                                $DataAssesment = $QryEventAssesment->get_result()->fetch_assoc();
                                                $QryEventAssesment->close();

                                                if (!$DataAssesment) {
                                                    $keterangan = "Data Tidak Ditemukan";
                                                } else {
                                                    $assesment_value = $DataAssesment['assesment_value'] ?? null;
                                                    $status_assesment = $DataAssesment['status_assesment'] ?? null;
                                                    $form_type = $DataForm['form_type'] ?? '';

                                                    $status_assesment = json_decode((string)$status_assesment, true);

                                                    if ($form_type === "checkbox") {
                                                        $assesment_value = json_decode((string)$assesment_value, true);
                                                    } elseif ($form_type === "file_foto" || $form_type === "file_pdf") {
                                                        $assesment_value = !empty($assesment_value)
                                                            ? "$base_url/assets/img/Assesment/$assesment_value"
                                                            : "";
                                                    }

                                                    $metadata = [
                                                        "id_event_assesment_form" => $id_event_assesment_form,
                                                        "id_event_peserta" => $id_event_peserta,
                                                        "form_type" => $form_type,
                                                        "assesment_value" => $assesment_value,
                                                        "status_assesment" => $status_assesment
                                                    ];
                                                    $keterangan = "success";
                                                    $code = 200;
                                                }
                                            }
                                        }
                                    }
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
