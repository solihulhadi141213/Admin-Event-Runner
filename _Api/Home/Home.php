<?php
        // ------------------------------------------------------------
        // Home API – summary statistics
        // ------------------------------------------------------------
        include '../../_Config/Connection.php';
        include '../../_Config/GlobalFunction.php';
        include '../../_Config/SettingGeneral.php';

        date_default_timezone_set('Asia/Jakarta');
        $now          = date('Y-m-d H:i:s');
        $service_name = 'Home Summary';

        $code       = 201;                 // default (error) code
        $keterangan = 'Terjadi kesalahan'; // default message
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
                    // 3. Verify token via prepared statement
                    // ------------------------------------------------
                    $stmt = $Conn->prepare('SELECT * FROM api_session WHERE xtoken = ?');
                    $stmt->bind_param('s', $xtoken);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $DataValidasiToken = $result->fetch_assoc();

                    if ($DataValidasiToken) {
                        $datetime_creat   = $DataValidasiToken['datetime_creat'];
                        $datetime_expired = $DataValidasiToken['datetime_expired'];

                        // ------------------------------------------------
                        // 4. Check token validity period
                        // ------------------------------------------------
                        if ($now >= $datetime_creat && $now <= $datetime_expired) {
                            // ------------------------------------------------
                            // 5. Gather statistics
                            // ------------------------------------------------
                            // Event count
                            $stmtEvt = $Conn->prepare('SELECT COUNT(*) AS cnt FROM event');
                            $stmtEvt->execute();
                            $resEvt = $stmtEvt->get_result()->fetch_assoc();
                            $jumlah_event = (int)$resEvt['cnt'];

                            // Member count (table name = member)
                            $stmtMbr = $Conn->prepare('SELECT COUNT(*) AS cnt FROM member');
                            $stmtMbr->execute();
                            $resMbr = $stmtMbr->get_result()->fetch_assoc();
                            $jumlah_member = (int)$resMbr['cnt'];

                            // Barang (product) count
                            $stmtBrg = $Conn->prepare('SELECT COUNT(*) AS cnt FROM barang');
                            $stmtBrg->execute();
                            $resBrg = $stmtBrg->get_result()->fetch_assoc();
                            $jumlah_barang = (int)$resBrg['cnt'];

                            // Unique IP viewers from web_log (column: ip_viewer)
                            $stmtLog = $Conn->prepare('SELECT COUNT(DISTINCT ip_viewer) AS cnt FROM web_log');
                            $stmtLog->execute();
                            $resLog = $stmtLog->get_result()->fetch_assoc();
                            $jumlah_viewer = (int)$resLog['cnt'];

                            // ------------------------------------------------
                            // 6. Build metadata payload
                            // ------------------------------------------------
                            $metadata = [
                                'jumlah_event'   => $jumlah_event,
                                'jumlah_member'  => $jumlah_member,
                                'jumlah_barang'  => $jumlah_barang,
                                'jumlah_viewer'  => $jumlah_viewer,
                            ];

        // ------------------------------------------------------------
        // 8. Retrieve latest 12 events with status and poster URL
        // ------------------------------------------------------------
        $stmtEvents = $Conn->prepare('SELECT nama_event, tanggal_mulai, tanggal_selesai, poster FROM event ORDER BY tanggal_mulai DESC LIMIT 12');
        $stmtEvents->execute();
        $resultEvents = $stmtEvents->get_result();
        $list_event = [];
        while ($row = $resultEvents->fetch_assoc()) {
            // Compute status based on current time
            $status = 'Finished';
            if ($now < $row['tanggal_mulai']) {
                $status = 'Upcoming';
            } elseif ($now >= $row['tanggal_mulai'] && $now <= $row['tanggal_selesai']) {
                $status = 'Ongoing';
            }
            // Build full poster URL if poster is set
            $posterUrl = '';
            if (!empty($row['poster'])) {
                $posterUrl = $base_url . '/assets/img/Poster/' . $row['poster'];
            }
            $list_event[] = [
                'nama_event'   => $row['nama_event'],
                'tanggal_mulai'=> $row['tanggal_mulai'],
                'status'       => $status,
                'poster'       => $posterUrl,
            ];
        }
        // Add the event list to metadata
        $metadata['list_event'] = $list_event;


                            // ------------------------------------------------
                            // 7. Log API call and set success response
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
        // Prepare final JSON response
        // ------------------------------------------------------------
        $response = [
            'message' => $keterangan,
            'code'    => $code,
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