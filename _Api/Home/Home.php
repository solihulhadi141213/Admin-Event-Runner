<?php

    declare(strict_types=1);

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
                $result            = $stmt->get_result();
                $DataValidasiToken = $result->fetch_assoc();
                $stmt->close();

                if (!$DataValidasiToken) {
                    $keterangan = 'X-Token Yang Digunakan Tidak Valid';
                } else {
                    $datetime_creat   = $DataValidasiToken['datetime_creat'];
                    $datetime_expired = $DataValidasiToken['datetime_expired'];

                    // ------------------------------------------------
                    // 4. Check token validity period
                    // ------------------------------------------------
                    if ($now < $datetime_creat || $now > $datetime_expired) {
                        $keterangan = 'X-Token Yang Digunakan Sudah Tidak Berlaku';
                    } else {
                        // --------------------------------------------
                        // 5. Gather summary counts
                        // --------------------------------------------
                        $stmtEvt      = $Conn->prepare('SELECT COUNT(*) AS cnt FROM event');
                        $stmtEvt->execute();
                        $jumlah_event = (int) $stmtEvt->get_result()->fetch_assoc()['cnt'];
                        $stmtEvt->close();

                        $stmtMbr       = $Conn->prepare('SELECT COUNT(*) AS cnt FROM member');
                        $stmtMbr->execute();
                        $jumlah_member = (int) $stmtMbr->get_result()->fetch_assoc()['cnt'];
                        $stmtMbr->close();

                        $stmtBrg       = $Conn->prepare('SELECT COUNT(*) AS cnt FROM barang');
                        $stmtBrg->execute();
                        $jumlah_barang = (int) $stmtBrg->get_result()->fetch_assoc()['cnt'];
                        $stmtBrg->close();

                        $stmtLog       = $Conn->prepare('SELECT COUNT(DISTINCT ip_viewer) AS cnt FROM web_log');
                        $stmtLog->execute();
                        $jumlah_viewer = (int) $stmtLog->get_result()->fetch_assoc()['cnt'];
                        $stmtLog->close();

                        $metadata = [
                            'jumlah_event'  => $jumlah_event,
                            'jumlah_member' => $jumlah_member,
                            'jumlah_barang' => $jumlah_barang,
                            'jumlah_viewer' => $jumlah_viewer,
                        ];

                        // --------------------------------------------
                        // 6. Retrieve latest 12 events
                        // --------------------------------------------
                        $stmtEvents = $Conn->prepare(
                            'SELECT nama_event, tanggal_mulai, tanggal_selesai, poster
                            FROM event
                            ORDER BY tanggal_mulai DESC
                            LIMIT 12'
                        );
                        $stmtEvents->execute();
                        $resultEvents = $stmtEvents->get_result();
                        $list_event   = [];

                        while ($row = $resultEvents->fetch_assoc()) {
                            $status = 'Finished';
                            if ($now < $row['tanggal_mulai']) {
                                $status = 'Upcoming';
                            } elseif ($now >= $row['tanggal_mulai'] && $now <= $row['tanggal_selesai']) {
                                $status = 'Ongoing';
                            }

                            $posterUrl = !empty($row['poster'])
                                ? $base_url . '/assets/img/Poster/' . $row['poster']
                                : '';

                            $list_event[] = [
                                'nama_event'    => $row['nama_event'],
                                'tanggal_mulai' => $row['tanggal_mulai'],
                                'status'        => $status,
                                'poster'        => $posterUrl,
                            ];
                        }
                        $stmtEvents->close();
                        $metadata['list_event'] = $list_event;

                        // --------------------------------------------
                        // 7. Retrieve latest 12 barang (products)
                        // --------------------------------------------
                        $stmtBarang = $Conn->prepare(
                            'SELECT id_barang, nama_barang, harga, foto
                            FROM barang
                            ORDER BY id_barang DESC
                            LIMIT 12'
                        );
                        $stmtBarang->execute();
                        $resultBarang = $stmtBarang->get_result();
                        $list_barang  = [];

                        while ($row = $resultBarang->fetch_assoc()) {
                            $fotoUrl = !empty($row['foto'])
                                ? $base_url . '/assets/img/Merchandise/' . $row['foto']
                                : '';

                            $list_barang[] = [
                                'id_barang'   => $row['id_barang'],
                                'nama_barang' => $row['nama_barang'],
                                'harga'       => $row['harga'],
                                'foto'        => $fotoUrl,
                            ];
                        }
                        $stmtBarang->close();
                        $metadata['list_barang'] = $list_barang;

                        // --------------------------------------------
                        // 8. Retrieve all web_faq entries
                        // --------------------------------------------
                        $stmtFaq = $Conn->prepare(
                            'SELECT id_web_faq, urutan, pertanyaan, jawaban
                            FROM web_faq
                            ORDER BY urutan ASC'
                        );
                        $stmtFaq->execute();
                        $resultFaq = $stmtFaq->get_result();
                        $list_faq  = [];

                        while ($row = $resultFaq->fetch_assoc()) {
                            $list_faq[] = [
                                'id_web_faq' => $row['id_web_faq'],
                                'urutan'     => $row['urutan'],
                                'pertanyaan' => $row['pertanyaan'],
                                'jawaban'    => $row['jawaban'],
                            ];
                        }
                        $stmtFaq->close();
                        $metadata['list_faq'] = $list_faq;

                        // --------------------------------------------
                        // 9. Retrieve all web_medsos entries
                        // --------------------------------------------
                        $stmtMedsos = $Conn->prepare(
                            'SELECT id_web_medsos, nama_medsos, url_medsos, logo
                            FROM web_medsos
                            ORDER BY id_web_medsos ASC'
                        );
                        $stmtMedsos->execute();
                        $resultMedsos = $stmtMedsos->get_result();
                        $list_medsos  = [];

                        while ($row = $resultMedsos->fetch_assoc()) {
                            $logoUrl = !empty($row['logo'])
                                ? $base_url . '/assets/img/Merchandise/' . $row['logo']
                                : '';

                            $list_medsos[] = [
                                'id_web_medsos' => $row['id_web_medsos'],
                                'nama_medsos'   => $row['nama_medsos'],
                                'url_medsos'    => $row['url_medsos'],
                                'logo'          => $logoUrl,
                            ];
                        }
                        $stmtMedsos->close();
                        $metadata['list_medsos'] = $list_medsos;

                        // --------------------------------------------
                        // 10. Retrieve all web_tentang entries
                        // --------------------------------------------
                        $stmtTentang = $Conn->prepare(
                            'SELECT id_web_tentang, judul, tentang
                            FROM web_tentang
                            ORDER BY id_web_tentang ASC'
                        );
                        $stmtTentang->execute();
                        $resultTentang = $stmtTentang->get_result();
                        $list_tentang  = [];

                        while ($row = $resultTentang->fetch_assoc()) {
                            $list_tentang[] = [
                                'id_web_tentang' => $row['id_web_tentang'],
                                'judul'          => $row['judul'],
                                'tentang'        => $row['tentang'],
                            ];
                        }
                        $stmtTentang->close();
                        $metadata['list_tentang'] = $list_tentang;

                        // --------------------------------------------
                        // 11. Retrieve latest 10 published testimoni
                        // --------------------------------------------
                        $stmtTestimoni = $Conn->prepare(
                            'SELECT id_web_testimoni, id_member, nik_name, penilaian, testimoni, foto_profil, sumber, datetime
                            FROM web_testimoni
                            WHERE status = ?
                            ORDER BY datetime DESC
                            LIMIT 10'
                        );
                        $status = 'Publish';
                        $stmtTestimoni->bind_param('s', $status);
                        $stmtTestimoni->execute();
                        $resultTestimoni = $stmtTestimoni->get_result();
                        $list_testimoni  = [];

                        while ($row = $resultTestimoni->fetch_assoc()) {
                            $list_testimoni[] = [
                                'id_web_testimoni' => $row['id_web_testimoni'],
                                'id_member'        => $row['id_member'],
                                'nik_name'         => $row['nik_name'],
                                'penilaian'        => $row['penilaian'],
                                'testimoni'        => $row['testimoni'],
                                'foto_profil'      => $row['foto_profil'],
                                'sumber'           => $row['sumber'],
                                'datetime'         => $row['datetime'],
                            ];
                        }
                        $stmtTestimoni->close();
                        $metadata['list_testimoni'] = $list_testimoni;

                        // --------------------------------------------
                        // 12. Add general settings to metadata
                        // --------------------------------------------
                        $metadata['setting_general'] = [
                            'title_page'      => $title_page ?? '',
                            'kata_kunci'      => $kata_kunci ?? '',
                            'deskripsi'       => $deskripsi ?? '',
                            'alamat_bisnis'   => $alamat_bisnis ?? '',
                            'email_bisnis'    => $email_bisnis ?? '',
                            'telepon_bisnis'  => $telepon_bisnis ?? '',
                            'favicon'         => $favicon ?? '',
                            'logo'            => $logo ?? '',
                            'base_url'        => $base_url ?? '',
                            'author_aplikasi' => $AuthorAplikasi ?? '',
                            'author_link'     => $AuthorLink ?? '',
                        ];

                        // --------------------------------------------
                        // 13. Log API call and set success response
                        // --------------------------------------------
                        $id_api_session    = $DataValidasiToken['id_api_session'];
                        $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                        $title_api_key     = GetDetailData(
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
                    }
                }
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
        'metadata' => $metadata,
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