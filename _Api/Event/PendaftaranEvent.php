<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Pendafataran Event";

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
                    $keterangan = "ID Member Login Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_event'])) {
                    $keterangan = "ID Event Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_event_kategori'])) {
                    $keterangan = "Kategori Event Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['nama'])) {
                    $keterangan = "Nama Peserta Tidak Boleh Kosong";
                } else {
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $email = validateAndSanitizeInput($Tangkap['email']);
                    $nama = validateAndSanitizeInput($Tangkap['nama']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                    $id_event_kategori = validateAndSanitizeInput($Tangkap['id_event_kategori']);

                    if (strlen((string)$Tangkap['id_event']) > 36) {
                        $keterangan = 'ID Event Tidak Valid Karena Terlalu Panjang';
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
                                // Validasi member_login
                                $stmtLogin = $Conn->prepare("SELECT id_member, datetime_expired FROM member_login WHERE id_member_login = ? LIMIT 1");
                                // Validasi member_login dan ambil nama dari tabel member
                                $stmtLogin = $Conn->prepare(
                                    "SELECT ml.id_member, ml.datetime_expired, m.nama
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
                                    $nama = !empty($Tangkap['nama'])
                                        ? validateAndSanitizeInput($Tangkap['nama'])
                                        : ($DataMember['nama'] ?? '');

                                    if ($datetime_expired < $now) {
                                        $keterangan = "Sessi Login Sudah Berakhir";
                                    } else {
                                        // Ambil data event (id_event, mulai_pendaftaran, selesai_pendaftaran) dalam 1 query
                                        $stmtEvent = $Conn->prepare("SELECT id_event, mulai_pendaftaran, selesai_pendaftaran FROM event WHERE id_event = ? LIMIT 1");
                                        $stmtEvent->bind_param("s", $id_event);
                                        $stmtEvent->execute();
                                        $DataEvent = $stmtEvent->get_result()->fetch_assoc();
                                        $stmtEvent->close();

                                        if (empty($DataEvent['id_event'])) {
                                            $keterangan = "ID Event Tidak Valid";
                                        } else {
                                            // Ambil data kategori event (id_event, biaya_pendaftaran) dalam 1 query
                                            $stmtKategori = $Conn->prepare("SELECT id_event, biaya_pendaftaran FROM event_kategori WHERE id_event_kategori = ? LIMIT 1");
                                            $stmtKategori->bind_param("s", $id_event_kategori);
                                            $stmtKategori->execute();
                                            $DataKategori = $stmtKategori->get_result()->fetch_assoc();
                                            $stmtKategori->close();

                                            if (empty($DataKategori['id_event'])) {
                                                $keterangan = "ID Kategori Event Tidak Valid";
                                            } elseif ($DataKategori['id_event'] !== $DataEvent['id_event']) {
                                                $keterangan = "Kategori Event Tidak Sesuai Dengan Event";
                                            } else {
                                                $mulai_pendaftaran = $DataEvent['mulai_pendaftaran'];
                                                $selesai_pendaftaran = $DataEvent['selesai_pendaftaran'];

                                                if ($now < $mulai_pendaftaran) {
                                                    $keterangan = "Pendaftaran Event Tersebut Belum Dimulai";
                                                } elseif ($now > $selesai_pendaftaran) {
                                                    $keterangan = "Pendaftaran Event Tersebut Sudah Berakhir";
                                                } else {
                                                    $biaya_pendaftaran = !empty($DataKategori['biaya_pendaftaran']) ? $DataKategori['biaya_pendaftaran'] : 0;
                                                    $status = ($biaya_pendaftaran == "0") ? "Lunas" : "Pending";
                                                    $id_event_peserta = GenerateToken(36);

                                                    // Insert data ke database 'event_peserta'
                                                    $stmtInsert = $Conn->prepare(
                                                        "INSERT INTO event_peserta (
                                                            id_event_peserta,
                                                            id_event,
                                                            id_event_kategori,
                                                            id_member,
                                                            nama,
                                                            email,
                                                            biaya_pendaftaran,
                                                            datetime,
                                                            status
                                                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                                                    );
                                                    $stmtInsert->bind_param(
                                                        "sssssssss",
                                                        $id_event_peserta,
                                                        $id_event,
                                                        $id_event_kategori,
                                                        $id_member,
                                                        $nama,
                                                        $email,
                                                        $biaya_pendaftaran,
                                                        $now,
                                                        $status
                                                    );
                                                    $insertOk = $stmtInsert->execute();
                                                    $stmtInsert->close();

                                                    if ($insertOk) {
                                                        $assesment_form = $Tangkap['assesment_form'] ?? [];
                                                        if (!empty($assesment_form) && is_array($assesment_form)) {
                                                            $jumlah_assesment = count($assesment_form);
                                                            $validasi_assesment = 0;

                                                            // Siapkan statement assesment sekali di luar loop
                                                            $stmt_assesment = $Conn->prepare(
                                                                "INSERT INTO event_assesment (id_event_assesment_form, id_event_peserta, assesment_value, status_assesment)
                                                                 VALUES (?, ?, ?, ?)"
                                                            );
                                                            $status_assesment_json = json_encode([
                                                                "status_assesment" => "Valid",
                                                                "komentar" => "",
                                                            ]);

                                                            foreach ($assesment_form as $assesment_form_list) {
                                                                $id_event_assesment_form = $assesment_form_list['id_event_assesment_form'];
                                                                $assesment_value = $assesment_form_list['assesment_value'];

                                                                $stmt_assesment->bind_param(
                                                                    "ssss",
                                                                    $id_event_assesment_form,
                                                                    $id_event_peserta,
                                                                    $assesment_value,
                                                                    $status_assesment_json
                                                                );
                                                                if ($stmt_assesment->execute()) {
                                                                    $validasi_assesment++;
                                                                }
                                                            }
                                                            $stmt_assesment->close();

                                                            if ($validasi_assesment === $jumlah_assesment) {
                                                                $keterangan = "success";
                                                                $code = 200;
                                                            } else {
                                                                $keterangan = "Gagal Menyimpan Data Assesment";
                                                                $code = 201;
                                                            }
                                                        } else {
                                                            $keterangan = "success";
                                                            $code = 200;
                                                        }
                                                    } else {
                                                        $keterangan = "Terjadi kesalahan saat menyimpan ke database";
                                                    }
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    $keterangan = "Kombinasi Password Dan Email Tidak Valid";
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
