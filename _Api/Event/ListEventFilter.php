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

$code       = 201;               // default HTTP‑like code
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
            // 3. Verify token against database (prepared stmt)
            // ------------------------------------------------
            $stmt = $Conn->prepare('SELECT * FROM api_session WHERE xtoken = ?');
            $stmt->bind_param('s', $xtoken);
            $stmt->execute();
            $result            = $stmt->get_result();
            $DataValidasiToken = $result->fetch_assoc();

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
                    if (!in_array($short_by, ['ASC', 'DESC'])) {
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
                    if (!in_array($order_by, $allowedOrderBy)) {
                        $order_by = 'tanggal_mulai';
                    }

                    $keyword    = $_GET['keyword'] ?? null;
                    $keyword_by = $_GET['keyword_by'] ?? null;
                    $allowedKeywordBy = $allowedOrderBy; // same whitelist
                    if ($keyword_by && !in_array($keyword_by, $allowedKeywordBy)) {
                        $keyword_by = null;
                    }

                    // ------------------------------------------------
                    // 6. Build base query (no mandatory date filter)
                    // ------------------------------------------------
                    $query      = 'SELECT * FROM event';
                    $params     = [];
                    $paramTypes = '';

                    if ($keyword) {
                        $keywordParam = "%{$keyword}%";
                        if ($keyword_by) {
                            // Single column search – start WHERE clause
                            $query .= " WHERE $keyword_by LIKE ?";
                            $params[]    = $keywordParam;
                            $paramTypes .= 's';
                        } else {
                            // Search all allowed columns – grouped ORs
                            $searchCols = implode(' LIKE ? OR ', $allowedKeywordBy) . ' LIKE ?';
                            $query .= " WHERE ($searchCols)";
                            foreach ($allowedKeywordBy as $_) {
                                $params[]    = $keywordParam;
                                $paramTypes .= 's';
                            }
                        }
                    }

                    // ------------------------------------------------
                    // 6b. Count total rows for pagination (same filters)
                    // ------------------------------------------------
                    $countQuery = preg_replace('/^SELECT \* FROM/', 'SELECT COUNT(*) as total FROM', $query);
                    $CountStmt  = $Conn->prepare($countQuery);
                    if (!empty($paramTypes)) {
                        $bindCount = array_merge([$paramTypes], $params);
                        $refCount  = [];
                        foreach ($bindCount as $i => $v) {
                            $refCount[$i] = &$bindCount[$i];
                        }
                        call_user_func_array([$CountStmt, 'bind_param'], $refCount);
                    }
                    $CountStmt->execute();
                    $resCount  = $CountStmt->get_result();
                    $rowCount  = $resCount->fetch_assoc();
                    $totalData = $rowCount['total'] ?? 0;
                    $totalPages = $limit > 0 ? (int)ceil($totalData / $limit) : 0;

                    // ------------------------------------------------
                    // Append ordering and pagination to main query
                    // ------------------------------------------------
                    $query .= " ORDER BY $order_by $short_by LIMIT $limit OFFSET $offset";

                    // ------------------------------------------------
                    // Prepare statement and bind parameters (if any)
                    // ------------------------------------------------
                    $QryEvent = $Conn->prepare($query);
                    if (!empty($paramTypes)) {
                        $bindParams = array_merge([$paramTypes], $params);
                        $ref        = [];
                        foreach ($bindParams as $i => $value) {
                            $ref[$i] = &$bindParams[$i];
                        }
                        call_user_func_array([$QryEvent, 'bind_param'], $ref);
                    }
                    $QryEvent->execute();
                    $resultEvent = $QryEvent->get_result();

                    // ------------------------------------------------
                    // 7. Fetch data (include poster URL)
                    // ------------------------------------------------
                    while ($DataEvent = $resultEvent->fetch_assoc()) {
                        $poster_event      = $DataEvent['poster'] ?? null;
                        $poster_event_url  = $poster_event ? "$base_url/assets/img/Poster/{$poster_event}" : null;

                        $metadata[] = [
                            'id_event'            => $DataEvent['id_event'] ?? null,
                            'tanggal_mulai'       => $DataEvent['tanggal_mulai'] ?? null,
                            'tanggal_selesai'     => $DataEvent['tanggal_selesai'] ?? null,
                            'mulai_pendaftaran'   => $DataEvent['mulai_pendaftaran'] ?? null,
                            'selesai_pendaftaran'=> $DataEvent['selesai_pendaftaran'] ?? null,
                            'nama_event'          => $DataEvent['nama_event'] ?? null,
                            'poster_event'        => $poster_event_url,
                        ];
                    }

                    // ------------------------------------------------
                    // 8. Log API call and finalise response status
                    // ------------------------------------------------
                    $id_api_session    = $DataValidasiToken['id_api_session'];
                    $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                    $title_api_key      = GetDetailData(
                        $Conn,
                        'setting_api_key',
                        'id_setting_api_key',
                        $id_setting_api_key,
                        'title_api_key'
                    );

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
            $stmt->close();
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
    'message'      => $keterangan,
    'code'         => $code,
    'page'         => $page ?? 1,
    'limit'        => $limit ?? 10,
    'total_data'   => $totalData ?? 0,
    'total_pages'  => $totalPages ?? 0,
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