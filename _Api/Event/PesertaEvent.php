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
        $code = 405;
    } else {
        try {
            $headers = getallheaders();

            if (!isset($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
                $code = 400;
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

                        $raw = file_get_contents('php://input');
                        $Tangkap = json_decode($raw, true);

                        if (empty($Tangkap['id_event'])) {
                            $keterangan = "ID Event Tidak Boleh Kosong";
                            $code = 400;
                        } else {
                            $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                            $batas = (!empty($Tangkap['limit']) && is_numeric($Tangkap['limit']) && (int)$Tangkap['limit'] > 0) ? (int)$Tangkap['limit'] : 100;
                            $page = (!empty($Tangkap['page']) && is_numeric($Tangkap['page']) && (int)$Tangkap['page'] > 0) ? (int)$Tangkap['page'] : 1;
                            $keyword_by = !empty($Tangkap['keyword_by']) ? validateAndSanitizeInput($Tangkap['keyword_by']) : "";
                            $keyword = !empty($Tangkap['keyword']) ? validateAndSanitizeInput($Tangkap['keyword']) : "";

                            // Whitelist kolom pencarian untuk mencegah SQL injection
                            $allowedKeywordBy = ['nama', 'email', 'status', 'id_event_peserta'];
                            if ($keyword_by !== '' && !in_array($keyword_by, $allowedKeywordBy, true)) {
                                $keyword_by = '';
                            }

                            $ShortBy = "DESC";
                            $OrderBy = "ep.datetime";
                            $posisi = ($page - 1) * $batas;

                            // Susun klausa WHERE dan parameter dinamis secara aman
                            $whereClause = " WHERE ep.id_event = ? AND ep.status = 'Lunas'";
                            $params = [$id_event];
                            $paramTypes = "s";

                            if ($keyword !== '') {
                                $keywordLike = "%" . $keyword . "%";
                                if ($keyword_by !== '') {
                                    $whereClause .= " AND ep.$keyword_by LIKE ?";
                                } else {
                                    $whereClause .= " AND ep.nama LIKE ?";
                                }
                                $params[] = $keywordLike;
                                $paramTypes .= "s";
                            }

                            // Hitung total data
                            $countQuery = "SELECT COUNT(ep.id_event_peserta) AS jml_data FROM event_peserta ep{$whereClause}";
                            $stmtCount = $Conn->prepare($countQuery);
                            $stmtCount->bind_param($paramTypes, ...$params);
                            $stmtCount->execute();
                            $rowCount = $stmtCount->get_result()->fetch_assoc();
                            $stmtCount->close();

                            $jml_data = (int)($rowCount['jml_data'] ?? 0);
                            $JmlHalaman = (int)ceil($jml_data / $batas);

                            // Ambil daftar peserta
                            $list_peserta = [];
                            if ($jml_data > 0) {
                                $dataQuery = "SELECT ep.id_event_peserta, ep.nama, ek.kategori
                                              FROM event_peserta ep
                                              LEFT JOIN event_kategori ek ON ep.id_event_kategori = ek.id_event_kategori
                                              {$whereClause}
                                              ORDER BY {$OrderBy} {$ShortBy}
                                              LIMIT ?, ?";
                                $dataParams = $params;
                                $dataParams[] = $posisi;
                                $dataParams[] = $batas;
                                $dataTypes = $paramTypes . "ii";

                                $stmtList = $Conn->prepare($dataQuery);
                                $stmtList->bind_param($dataTypes, ...$dataParams);
                                $stmtList->execute();
                                $resultList = $stmtList->get_result();
                                while ($DataEvent = $resultList->fetch_assoc()) {
                                    $list_peserta[] = [
                                        "id_event_peserta" => $DataEvent['id_event_peserta'] ?? null,
                                        "nama" => $DataEvent['nama'] ?? null,
                                        "kategori" => $DataEvent['kategori'] ?? null,
                                    ];
                                }
                                $stmtList->close();
                            }

                            $metadata = [
                                "curent_page" => $page,
                                "total_page" => $JmlHalaman,
                                "total_data" => $jml_data,
                                "list_peserta" => $list_peserta,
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
                    } else {
                        $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                        $code = 401;
                    }
                } else {
                    $keterangan = "X-Token Yang Digunakan Tidak Valid";
                    $code = 401;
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
