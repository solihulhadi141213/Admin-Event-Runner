<?php
// ------------------------------------------------------------
// Include configuration and utility files
// ------------------------------------------------------------
include '../../_Config/Connection.php';
include '../../_Config/GlobalFunction.php';
include '../../_Config/SettingGeneral.php';

// ------------------------------------------------------------
// Set timezone and initialise default response values
// ------------------------------------------------------------
date_default_timezone_set('Asia/Jakarta');
$now          = date('Y-m-d H:i:s');
$service_name = 'List Event';

$code       = 201;
$keterangan = 'Terjadi kesalahan';
$metadata   = [];

// ------------------------------------------------------------
// 1. Validate request method (must be GET)
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $keterangan = 'Metode Pengiriman Data Hanya Boleh Menggunakan GET';
} else {
    try {
        // ----------------------------------------------------
        // 2. Retrieve and validate required header: x-token
        // ----------------------------------------------------
        $headers = getallheaders();
        if (!isset($headers['x-token'])) {
            $keterangan = 'x-token Tidak Boleh Kosong';
        } else {
            $xtoken = validateAndSanitizeInput($headers['x-token']);

            // ------------------------------------------------
            // 3. Verify token & fetch title_api_key inline
            // ------------------------------------------------
            $stmt = $Conn->prepare(
                'SELECT a.id_api_session, a.id_setting_api_key, a.datetime_creat, a.datetime_expired, s.title_api_key
                 FROM api_session a
                 LEFT JOIN setting_api_key s ON a.id_setting_api_key = s.id_setting_api_key
                 WHERE a.xtoken = ?
                 LIMIT 1'
            );
            $stmt->bind_param('s', $xtoken);
            $stmt->execute();
            $DataValidasiToken = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($DataValidasiToken) {
                $datetime_creat   = $DataValidasiToken['datetime_creat'];
                $datetime_expired = $DataValidasiToken['datetime_expired'];

                // ------------------------------------------------
                // 4. Check token validity period
                // ------------------------------------------------
                if ($now >= $datetime_creat && $now <= $datetime_expired) {
                    // ------------------------------------------------
                    // 5. Extract and validate query parameters
                    // ------------------------------------------------
                    $limit  = (isset($_GET['limit']) && is_numeric($_GET['limit']) && $_GET['limit'] > 0)
                        ? (int)$_GET['limit'] : 10;
                    $page   = (isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0)
                        ? (int)$_GET['page'] : 1;
                    $offset = ($page - 1) * $limit;

                    $short_by = strtoupper($_GET['short_by'] ?? 'DESC');
                    if (!in_array($short_by, ['ASC', 'DESC'], true)) {
                        $short_by = 'DESC';
                    }

                    $allowedOrderBy = [
                        'tanggal_mulai',
                        'tanggal_selesai',
                        'mulai_pendaftaran',
                        'selesai_pendaftaran',
                        'nama_event',
                    ];
                    $order_by = $_GET['order_by'] ?? 'tanggal_mulai';
                    if (!in_array($order_by, $allowedOrderBy, true)) {
                        $order_by = 'tanggal_mulai';
                    }

                    $keyword    = $_GET['keyword'] ?? null;
                    $keyword_by = $_GET['keyword_by'] ?? null;
                    if ($keyword_by && !in_array($keyword_by, $allowedOrderBy, true)) {
                        $keyword_by = null;
                    }

                    // ------------------------------------------------
                    // 6. Build base filter clause
                    // ------------------------------------------------
                    $whereClause = '';
                    $params      = [];
                    $paramTypes  = '';

                    if ($keyword) {
                        $keywordParam = "%{$keyword}%";
                        if ($keyword_by) {
                            $whereClause = " WHERE $keyword_by LIKE ?";
                            $params[]    = $keywordParam;
                            $paramTypes .= 's';
                        } else {
                            $searchCols  = implode(' LIKE ? OR ', $allowedOrderBy) . ' LIKE ?';
                            $whereClause = " WHERE ($searchCols)";
                            foreach ($allowedOrderBy as $_) {
                                $params[]    = $keywordParam;
                                $paramTypes .= 's';
                            }
                        }
                    }

                    // ------------------------------------------------
                    // 6b. Count total rows for pagination
                    // ------------------------------------------------
                    $countQuery = "SELECT COUNT(*) AS total FROM event{$whereClause}";
                    $CountStmt  = $Conn->prepare($countQuery);
                    if (!empty($paramTypes)) {
                        $CountStmt->bind_param($paramTypes, ...$params);
                    }
                    $CountStmt->execute();
                    $rowCount   = $CountStmt->get_result()->fetch_assoc();
                    $CountStmt->close();

                    $totalData  = (int)($rowCount['total'] ?? 0);
                    $totalPages = $limit > 0 ? (int)ceil($totalData / $limit) : 0;

                    // ------------------------------------------------
                    // 7. Fetch paginated data
                    // ------------------------------------------------
                    $dataQuery  = "SELECT id_event, tanggal_mulai, tanggal_selesai, mulai_pendaftaran, selesai_pendaftaran, nama_event, poster FROM event{$whereClause} ORDER BY $order_by $short_by LIMIT ? OFFSET ?";
                    $dataParams = $params;
                    $dataParams[] = $limit;
                    $dataParams[] = $offset;
                    $dataTypes  = $paramTypes . 'ii';

                    $QryEvent = $Conn->prepare($dataQuery);
                    $QryEvent->bind_param($dataTypes, ...$dataParams);
                    $QryEvent->execute();
                    $resultEvent = $QryEvent->get_result();

                    while ($DataEvent = $resultEvent->fetch_assoc()) {
                        $poster_event     = $DataEvent['poster'] ?? null;
                        $poster_event_url = $poster_event ? "$base_url/assets/img/Poster/{$poster_event}" : null;

                        $metadata[] = [
                            'id_event'            => $DataEvent['id_event'] ?? null,
                            'tanggal_mulai'       => $DataEvent['tanggal_mulai'] ?? null,
                            'tanggal_selesai'     => $DataEvent['tanggal_selesai'] ?? null,
                            'mulai_pendaftaran'   => $DataEvent['mulai_pendaftaran'] ?? null,
                            'selesai_pendaftaran' => $DataEvent['selesai_pendaftaran'] ?? null,
                            'nama_event'          => $DataEvent['nama_event'] ?? null,
                            'poster_event'        => $poster_event_url,
                        ];
                    }
                    $QryEvent->close();

                    // ------------------------------------------------
                    // 8. Log API call and finalise response status
                    // ------------------------------------------------
                    $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                    $title_api_key      = $DataValidasiToken['title_api_key'] ?? '';

                    $SimpanLog = insertLogApi(
                        $Conn,
                        $id_setting_api_key,
                        $title_api_key,
                        $service_name,
                        200,
                        'success',
                        $now
                    );
                    if ($SimpanLog !== 'Success') {
                        $keterangan = 'Gagal Menyimpan Log Service';
                        $code       = 201;
                    } else {
                        $keterangan = 'success';
                        $code       = 200;
                    }
                } else {
                    $keterangan = 'X-Token Yang Digunakan Sudah Tidak Berlaku';
                }
            } else {
                $keterangan = 'X-Token Yang Digunakan Tidak Valid';
            }
        }
    } catch (Exception $e) {
        $keterangan = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        $code       = 500;
    }
}

// ------------------------------------------------------------
// Prepare final JSON response (includes pagination info)
// ------------------------------------------------------------
$response = [
    'message'     => $keterangan,
    'code'        => $code,
    'page'        => $page ?? 1,
    'limit'       => $limit ?? 10,
    'total_data'  => $totalData ?? 0,
    'total_pages' => $totalPages ?? 0,
];

$Array = [
    'response' => $response,
    'metadata' => $metadata ?? [],
];

header('Expires: ' . gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Content-Type: application/json');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, x-token, token');

echo json_encode($Array, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
exit();
?>
