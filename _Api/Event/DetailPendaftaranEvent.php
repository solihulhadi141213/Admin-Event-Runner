<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Detail Event Peserta";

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

                        if (empty($_GET['id'])) {
                            $keterangan = "ID Event Tidak Boleh Kosong!";
                        } else {
                            $id_event_peserta = validateAndSanitizeInput($_GET['id']);

                            // Ambil detail peserta, event, dan kategori dalam 1 query JOIN (menggantikan 18 GetDetailData)
                            $stmtDetail = $Conn->prepare(
                                "SELECT
                                    ep.id_event_peserta,
                                    ep.id_event,
                                    ep.id_event_kategori,
                                    ep.nama,
                                    ep.email,
                                    ep.biaya_pendaftaran,
                                    ep.datetime,
                                    ep.status,
                                    e.nama_event,
                                    e.keterangan AS deskripsi_event,
                                    e.tanggal_mulai,
                                    e.tanggal_selesai,
                                    e.mulai_pendaftaran,
                                    e.selesai_pendaftaran,
                                    e.sertifikat,
                                    ek.kategori AS nama_kategori,
                                    ek.deskripsi AS deskripsi_kategori,
                                    ek.biaya_pendaftaran AS biaya_pendaftaran_kategori
                                 FROM event_peserta ep
                                 LEFT JOIN event e ON ep.id_event = e.id_event
                                 LEFT JOIN event_kategori ek ON ep.id_event_kategori = ek.id_event_kategori
                                 WHERE ep.id_event_peserta = ?
                                 LIMIT 1"
                            );
                            $stmtDetail->bind_param("s", $id_event_peserta);
                            $stmtDetail->execute();
                            $DataDetail = $stmtDetail->get_result()->fetch_assoc();
                            $stmtDetail->close();

                            if (empty($DataDetail['id_event_peserta'])) {
                                $keterangan = "ID Event Peserta Tidak Valid";
                            } else {
                                $sertifikat_event = $DataDetail['sertifikat'] ?? '';
                                $sertifikat_event_arry = !empty($sertifikat_event) ? json_decode($sertifikat_event, true) : null;

                                $kategori = [
                                    "id_event_kategori" => $DataDetail['id_event_kategori'] ?? '',
                                    "kategori" => $DataDetail['nama_kategori'] ?? '',
                                    "deskripsi" => $DataDetail['deskripsi_kategori'] ?? '',
                                    "biaya_pendaftaran" => $DataDetail['biaya_pendaftaran_kategori'] ?? ''
                                ];
                                $event = [
                                    "nama_event" => $DataDetail['nama_event'] ?? '',
                                    "keterangan" => $DataDetail['deskripsi_event'] ?? '',
                                    "tanggal_mulai" => $DataDetail['tanggal_mulai'] ?? '',
                                    "tanggal_selesai" => $DataDetail['tanggal_selesai'] ?? '',
                                    "mulai_pendaftaran" => $DataDetail['mulai_pendaftaran'] ?? '',
                                    "selesai_pendaftaran" => $DataDetail['selesai_pendaftaran'] ?? '',
                                    "sertifikat" => $sertifikat_event_arry
                                ];
                                $metadata = [
                                    "id_event" => $DataDetail['id_event'] ?? '',
                                    "id_event_kategori" => $DataDetail['id_event_kategori'] ?? '',
                                    "nama" => $DataDetail['nama'] ?? '',
                                    "email" => $DataDetail['email'] ?? '',
                                    "biaya_pendaftaran" => $DataDetail['biaya_pendaftaran'] ?? '',
                                    "datetime" => $DataDetail['datetime'] ?? '',
                                    "status" => $DataDetail['status'] ?? '',
                                    "kategori" => $kategori,
                                    "event" => $event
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
