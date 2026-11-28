<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Detail Event";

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
                            $id_event = validateAndSanitizeInput($_GET['id']);

                            // Ambil seluruh detail event dalam 1 query (menggantikan 9 GetDetailData)
                            $stmtEvent = $Conn->prepare(
                                "SELECT id_event, tanggal_mulai, tanggal_selesai, mulai_pendaftaran, selesai_pendaftaran, nama_event, keterangan, poster, rute
                                 FROM event
                                 WHERE id_event = ?
                                 LIMIT 1"
                            );
                            $stmtEvent->bind_param("s", $id_event);
                            $stmtEvent->execute();
                            $DataEvent = $stmtEvent->get_result()->fetch_assoc();
                            $stmtEvent->close();

                            if (empty($DataEvent['id_event'])) {
                                $keterangan = "ID Event Tidak Valid";
                            } else {
                                // List Poster
                                $event_poster = [];
                                $QryPosterEvent = $Conn->prepare("SELECT id_event_poster, poster_event FROM event_poster WHERE id_event = ? ORDER BY id_event_poster ASC");
                                $QryPosterEvent->bind_param("s", $id_event);
                                $QryPosterEvent->execute();
                                $ResultPosterEvent = $QryPosterEvent->get_result();
                                while ($DataPosterEvent = $ResultPosterEvent->fetch_assoc()) {
                                    $poster_event = $DataPosterEvent['poster_event'];
                                    $event_poster[] = [
                                        "id_event_poster" => $DataPosterEvent['id_event_poster'],
                                        "poster_event" => $poster_event,
                                        "poster_event_url" => "$base_url/assets/img/Poster/$poster_event",
                                    ];
                                }
                                $QryPosterEvent->close();

                                // List Kategori
                                $kategori = [];
                                $QryKategori = $Conn->prepare("SELECT id_event_kategori, kategori, deskripsi, rute, biaya_pendaftaran FROM event_kategori WHERE id_event = ? ORDER BY id_event_kategori ASC");
                                $QryKategori->bind_param("s", $id_event);
                                $QryKategori->execute();
                                $ResultKategori = $QryKategori->get_result();
                                while ($DataKategori = $ResultKategori->fetch_assoc()) {
                                    $rute_list = $DataKategori['rute'];
                                    $kategori[] = [
                                        "id_event_kategori" => $DataKategori['id_event_kategori'],
                                        "kategori" => $DataKategori['kategori'],
                                        "deskripsi" => empty($DataKategori['deskripsi']) ? "" : $DataKategori['deskripsi'],
                                        "rute" => "$base_url/assets/img/Rute/$rute_list",
                                        "biaya_pendaftaran" => empty($DataKategori['biaya_pendaftaran']) ? "" : $DataKategori['biaya_pendaftaran']
                                    ];
                                }
                                $QryKategori->close();

                                $poster = $DataEvent['poster'] ?? '';
                                $rute = $DataEvent['rute'] ?? '';
                                $metadata = [
                                    "id_event" => $id_event,
                                    "tanggal_mulai" => $DataEvent['tanggal_mulai'] ?? '',
                                    "tanggal_selesai" => $DataEvent['tanggal_selesai'] ?? '',
                                    "mulai_pendaftaran" => $DataEvent['mulai_pendaftaran'] ?? '',
                                    "selesai_pendaftaran" => $DataEvent['selesai_pendaftaran'] ?? '',
                                    "nama_event" => $DataEvent['nama_event'] ?? '',
                                    "keterangan" => $DataEvent['keterangan'] ?? '',
                                    "poster" => "$base_url/assets/img/Poster/$poster",
                                    "event_poster" => $event_poster,
                                    "rute" => "$base_url/assets/img/Rute/$rute",
                                    "kategori" => $kategori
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
