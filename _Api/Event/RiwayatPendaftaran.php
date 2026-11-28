<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Riwayat Pendaftaran";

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

                if (!isset($Tangkap['email'])) {
                    $keterangan = "Email Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_member_login'])) {
                    $keterangan = "ID Login Tidak Boleh Kosong";
                } else {
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $email = validateAndSanitizeInput($Tangkap['email']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);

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

                            // Validasi member_login + email member inline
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
                                        $keterangan = "Email dengan ID Login Tidak Sesuai ($email_member | $email)";
                                    } else {
                                        // Ambil riwayat pendaftaran + detail event + detail kategori dalam 1 query JOIN (menghindari N+1)
                                        $QryEvent = $Conn->prepare(
                                            "SELECT
                                                ep.id_event_peserta,
                                                ep.id_event,
                                                ep.id_event_kategori,
                                                ep.nama,
                                                ep.email,
                                                ep.datetime,
                                                ep.status,
                                                e.tanggal_mulai,
                                                e.tanggal_selesai,
                                                e.mulai_pendaftaran,
                                                e.selesai_pendaftaran,
                                                e.nama_event,
                                                e.keterangan AS keterangan_event,
                                                ek.kategori AS nama_kategori,
                                                ek.deskripsi AS deskripsi_kategori,
                                                ek.biaya_pendaftaran AS biaya_pendaftaran_kategori
                                             FROM event_peserta ep
                                             LEFT JOIN event e ON ep.id_event = e.id_event
                                             LEFT JOIN event_kategori ek ON ep.id_event_kategori = ek.id_event_kategori
                                             WHERE ep.id_member = ?
                                             ORDER BY ep.datetime DESC"
                                        );
                                        $QryEvent->bind_param("s", $id_member);
                                        $QryEvent->execute();
                                        $resultEvent = $QryEvent->get_result();

                                        while ($DataEvent = $resultEvent->fetch_assoc()) {
                                            $event = [
                                                "id_event" => $DataEvent['id_event'],
                                                "tanggal_mulai" => $DataEvent['tanggal_mulai'] ?? '',
                                                "tanggal_selesai" => $DataEvent['tanggal_selesai'] ?? '',
                                                "mulai_pendaftaran" => $DataEvent['mulai_pendaftaran'] ?? '',
                                                "selesai_pendaftaran" => $DataEvent['selesai_pendaftaran'] ?? '',
                                                "nama_event" => $DataEvent['nama_event'] ?? '',
                                                "keterangan" => $DataEvent['keterangan_event'] ?? ''
                                            ];
                                            $kategori = [
                                                "id_event_kategori" => $DataEvent['id_event_kategori'],
                                                "kategori" => $DataEvent['nama_kategori'] ?? '',
                                                "deskripsi" => $DataEvent['deskripsi_kategori'] ?? '',
                                                "biaya_pendaftaran" => $DataEvent['biaya_pendaftaran_kategori'] ?? ''
                                            ];
                                            $metadata[] = [
                                                "id_event_peserta" => $DataEvent['id_event_peserta'],
                                                "event" => $event,
                                                "kategori" => $kategori,
                                                "nama" => $DataEvent['nama'],
                                                "email" => $DataEvent['email'],
                                                "datetime" => $DataEvent['datetime'],
                                                "status" => $DataEvent['status']
                                            ];
                                        }
                                        $QryEvent->close();

                                        if (empty($metadata)) {
                                            $keterangan = "Anda Belum Memiliki Riwayat Ikut Serta Dalam Event Apapun";
                                        } else {
                                            // Simpan log API sekali setelah seluruh data diambil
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
                                }
                            } else {
                                $keterangan = "ID Login Tidak Valid";
                            }
                        } else {
                            $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                        }
                    } else {
                        $keterangan = "X-Token Yang Digunakan Tidak Valid";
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
