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
                        } elseif (empty($Tangkap['email'])) {
                            $keterangan = "Email Member Tidak Boleh Kosong";
                            $code = 400;
                        } elseif (empty($Tangkap['id_member_login'])) {
                            $keterangan = "ID Member Tidak Boleh Kosong";
                            $code = 400;
                        } else {
                            $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                            $email = validateAndSanitizeInput($Tangkap['email']);
                            $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);

                            // Validasi member_login + email member dalam 1 query JOIN
                            $stmtLogin = $Conn->prepare(
                                "SELECT ml.id_member, ml.datetime_expired, m.email AS email_member
                                 FROM member_login ml
                                 LEFT JOIN member m ON ml.id_member = m.id_member
                                 WHERE ml.id_member_login = ?
                                 LIMIT 1"
                            );
                            $stmtLogin->bind_param("s", $id_member_login);
                            $stmtLogin->execute();
                            $DataMember = $stmtLogin->get_result()->fetch_assoc();
                            $stmtLogin->close();

                            if (!empty($DataMember['id_member'])) {
                                $id_member = $DataMember['id_member'];
                                $datetime_expired = $DataMember['datetime_expired'];

                                if ($datetime_expired < $now) {
                                    $keterangan = "Sessi Login Sudah Berakhir";
                                } else {
                                    $email_member = $DataMember['email_member'] ?? '';
                                    if ($email_member !== $email) {
                                        $keterangan = "Email dengan ID Login Tidak Sesuai";
                                    } else {
                                        // Ambil peserta event beserta kategori inline (LEFT JOIN)
                                        $QryPeserta = $Conn->prepare(
                                            "SELECT ep.*, ek.kategori AS nama_kategori
                                             FROM event_peserta ep
                                             LEFT JOIN event_kategori ek ON ep.id_event_kategori = ek.id_event_kategori
                                             WHERE ep.id_event = ? AND ep.id_member = ?
                                             ORDER BY ep.datetime DESC"
                                        );
                                        $QryPeserta->bind_param("ss", $id_event, $id_member);
                                        $QryPeserta->execute();
                                        $ResultPeserta = $QryPeserta->get_result();

                                        // Siapkan statement assesment + JOIN event_assesment_form sekali di luar loop
                                        $QryAssesment = $Conn->prepare(
                                            "SELECT ea.id_event_assesment_form, ea.assesment_value, eaf.form_name
                                             FROM event_assesment ea
                                             LEFT JOIN event_assesment_form eaf ON ea.id_event_assesment_form = eaf.id_event_assesment_form
                                             WHERE ea.id_event_peserta = ?"
                                        );

                                        $list_peserta = [];
                                        $kode_transaksi = "";
                                        while ($DataPeserta = $ResultPeserta->fetch_assoc()) {
                                            $id_event_peserta = $DataPeserta['id_event_peserta'] ?? "";
                                            $kode_transaksi = $DataPeserta['kode_transaksi'] ?? "";

                                            $QryAssesment->bind_param("s", $id_event_peserta);
                                            $QryAssesment->execute();
                                            $ResultAssesment = $QryAssesment->get_result();
                                            $list_assesment = [];
                                            while ($DataAssesment = $ResultAssesment->fetch_assoc()) {
                                                $list_assesment[] = [
                                                    "id_event_assesment_form" => $DataAssesment['id_event_assesment_form'],
                                                    "form_name" => $DataAssesment['form_name'] ?? '',
                                                    "assesment_value" => $DataAssesment['assesment_value'],
                                                ];
                                            }

                                            $list_peserta[] = [
                                                "id_event_peserta" => $DataPeserta['id_event_peserta'] ?? null,
                                                "id_event" => $DataPeserta['id_event'] ?? null,
                                                "id_event_kategori" => $DataPeserta['id_event_kategori'] ?? null,
                                                "kategori" => $DataPeserta['nama_kategori'] ?? '',
                                                "id_member" => $DataPeserta['id_member'] ?? null,
                                                "kode_transaksi" => $DataPeserta['kode_transaksi'] ?? null,
                                                "nama" => $DataPeserta['nama'] ?? null,
                                                "email" => $DataPeserta['email'] ?? null,
                                                "biaya_pendaftaran" => $DataPeserta['biaya_pendaftaran'] ?? null,
                                                "datetime" => $DataPeserta['datetime'] ?? null,
                                                "status" => $DataPeserta['status'] ?? null,
                                                "list_assesment" => $list_assesment
                                            ];
                                        }
                                        $QryAssesment->close();
                                        $QryPeserta->close();

                                        // Ambil seluruh detail transaksi dalam 1 query (menggantikan 7 GetDetailData)
                                        $detail_transaksi = [];
                                        if (!empty($kode_transaksi)) {
                                            $stmtTrans = $Conn->prepare(
                                                "SELECT datetime, tagihan, ppn_pph, biaya_layanan, potongan_lainnya, jumlah, status
                                                 FROM transaksi
                                                 WHERE kode_transaksi = ?
                                                 LIMIT 1"
                                            );
                                            $stmtTrans->bind_param("s", $kode_transaksi);
                                            $stmtTrans->execute();
                                            $DataTrans = $stmtTrans->get_result()->fetch_assoc();
                                            $stmtTrans->close();

                                            if ($DataTrans) {
                                                $detail_transaksi = [
                                                    "kode_transaksi" => $kode_transaksi,
                                                    "datetime" => $DataTrans['datetime'] ?? '',
                                                    "tagihan" => $DataTrans['tagihan'] ?? '',
                                                    "ppn_pph" => $DataTrans['ppn_pph'] ?? '',
                                                    "biaya_layanan" => $DataTrans['biaya_layanan'] ?? '',
                                                    "potongan_lainnya" => $DataTrans['potongan_lainnya'] ?? '',
                                                    "jumlah" => $DataTrans['jumlah'] ?? '',
                                                    "status" => $DataTrans['status'] ?? '',
                                                ];
                                            }
                                        }

                                        $metadata = [
                                            "list_peserta" => $list_peserta,
                                            "detail_transaksi" => $detail_transaksi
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
                                $keterangan = "Sessi Login Tidak Ditemukan";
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
