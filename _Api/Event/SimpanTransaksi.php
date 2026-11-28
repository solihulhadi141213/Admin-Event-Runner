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

                if (!isset($Tangkap['id_member_login'])) {
                    $keterangan = "ID member Login Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_event'])) {
                    $keterangan = "ID Event Tidak Boleh Kosong";
                } else {
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $id_member_login = validateAndSanitizeInput($Tangkap['id_member_login']);
                    $id_event = validateAndSanitizeInput($Tangkap['id_event']);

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
                            // Validasi id_member_login + ambil data member inline (menggantikan 3 GetDetailData)
                            $stmtLogin = $Conn->prepare(
                                "SELECT ml.id_member, ml.datetime_expired, m.nama, m.kontak, m.email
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
                                    // Validasi id_event menggunakan prepared statement
                                    $stmtEvent = $Conn->prepare("SELECT id_event FROM event WHERE id_event = ? LIMIT 1");
                                    $stmtEvent->bind_param("s", $id_event);
                                    $stmtEvent->execute();
                                    $DataEvent = $stmtEvent->get_result()->fetch_assoc();
                                    $stmtEvent->close();

                                    if (empty($DataEvent['id_event'])) {
                                        $keterangan = "ID Event Tidak Valid";
                                    } else {
                                        $kode_transaksi = GenerateToken(36);

                                        $nama = (string)($DataMember['nama'] ?? '');
                                        $explode = explode(' ', trim($nama), 2);
                                        $first_name = $explode[0] ?? '';
                                        $last_name = $explode[1] ?? '';
                                        $kontak = $DataMember['kontak'] ?? '';
                                        $email = $DataMember['email'] ?? '';

                                        // Hitung subtotal biaya pendaftaran langsung dengan SUM() prepared statement
                                        $stmtSubtotal = $Conn->prepare("SELECT COALESCE(SUM(biaya_pendaftaran), 0) AS subtotal FROM event_peserta WHERE id_event = ? AND id_member = ?");
                                        $stmtSubtotal->bind_param("ss", $id_event, $id_member);
                                        $stmtSubtotal->execute();
                                        $rowSubtotal = $stmtSubtotal->get_result()->fetch_assoc();
                                        $stmtSubtotal->close();
                                        $subtotal = (float)($rowSubtotal['subtotal'] ?? 0);

                                        // Ambil seluruh setting_transaksi dalam 1 query (menggantikan 4 GetDetailData)
                                        $kategoriSetting = 'Pendaftaran';
                                        $stmtSetting = $Conn->prepare(
                                            "SELECT ppn_pph, biaya_layanan, biaya_lainnya, potongan_lainnya
                                             FROM setting_transaksi
                                             WHERE kategori = ?
                                             LIMIT 1"
                                        );
                                        $stmtSetting->bind_param("s", $kategoriSetting);
                                        $stmtSetting->execute();
                                        $DataSetting = $stmtSetting->get_result()->fetch_assoc();
                                        $stmtSetting->close();

                                        $ppn_pph_pendaftaran = (float)($DataSetting['ppn_pph'] ?? 0);
                                        $biaya_layanan_pendaftaran = (float)($DataSetting['biaya_layanan'] ?? 0);
                                        $biaya_lainnya_pendaftaran = $DataSetting['biaya_lainnya'] ?? '';
                                        $potongan_lainnya_pendaftaran = $DataSetting['potongan_lainnya'] ?? '';

                                        // Hitung PPN
                                        $rp_ppn = (!empty($ppn_pph_pendaftaran) && !empty($subtotal))
                                            ? round(($ppn_pph_pendaftaran / 100) * $subtotal)
                                            : 0;

                                        $total_biaya = 0;
                                        $total_potongan = 0;
                                        $json_biaya = [];
                                        $json_potongan = [];

                                        // Hitung biaya lainnya
                                        if (!empty($biaya_lainnya_pendaftaran)) {
                                            $biaya_lainnya_arry = json_decode($biaya_lainnya_pendaftaran, true);
                                            if (is_array($biaya_lainnya_arry) && count($biaya_lainnya_arry) > 0) {
                                                foreach ($biaya_lainnya_arry as $item) {
                                                    $nominal_biaya = (float)($item['nominal_biaya'] ?? 0);
                                                    $total_biaya += $nominal_biaya;
                                                    $json_biaya[] = [
                                                        'nama_biaya' => $item['nama_biaya'] ?? '',
                                                        'nominal_biaya' => $nominal_biaya,
                                                    ];
                                                }
                                            }
                                        }

                                        // Hitung potongan
                                        if (!empty($potongan_lainnya_pendaftaran)) {
                                            $potongan_lainnya_arry = json_decode($potongan_lainnya_pendaftaran, true);
                                            if (is_array($potongan_lainnya_arry) && count($potongan_lainnya_arry) > 0) {
                                                foreach ($potongan_lainnya_arry as $item) {
                                                    $nominal_potongan = (float)($item['nominal_potongan'] ?? 0);
                                                    $total_potongan += $nominal_potongan;
                                                    $json_potongan[] = [
                                                        'nama_potongan' => $item['nama_potongan'] ?? '',
                                                        'nominal_potongan' => $nominal_potongan,
                                                    ];
                                                }
                                            }
                                        }

                                        $json_biaya_str = json_encode($json_biaya);
                                        $json_potongan_str = json_encode($json_potongan);
                                        $kategori = "Pendaftaran";
                                        $status = "Pending";

                                        $raw_member = json_encode([
                                            "id_member" => $id_member,
                                            "nama" => $nama,
                                            "first_name" => $first_name,
                                            "last_name" => $last_name,
                                            "email" => $email,
                                            "kontak" => $kontak
                                        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

                                        $jumlah_total_transaksi = ($subtotal + $rp_ppn + $biaya_layanan_pendaftaran + $total_biaya) - $total_potongan;
                                        $ongkir = 0;

                                        // Insert data transaksi
                                        $stmtInsert = $Conn->prepare(
                                            "INSERT INTO transaksi (
                                                kode_transaksi,
                                                id_member,
                                                raw_member,
                                                kategori,
                                                datetime,
                                                tagihan,
                                                ongkir,
                                                ppn_pph,
                                                biaya_layanan,
                                                biaya_lainnya,
                                                potongan_lainnya,
                                                jumlah,
                                                status
                                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                                        );
                                        $stmtInsert->bind_param(
                                            "sssssssssssss",
                                            $kode_transaksi,
                                            $id_member,
                                            $raw_member,
                                            $kategori,
                                            $now,
                                            $subtotal,
                                            $ongkir,
                                            $rp_ppn,
                                            $biaya_layanan_pendaftaran,
                                            $json_biaya_str,
                                            $json_potongan_str,
                                            $jumlah_total_transaksi,
                                            $status
                                        );
                                        $insertOk = $stmtInsert->execute();
                                        $stmtInsert->close();

                                        if ($insertOk) {
                                            $stmt_update = $Conn->prepare("UPDATE event_peserta SET kode_transaksi = ? WHERE id_event = ? AND id_member = ?");
                                            $stmt_update->bind_param('sss', $kode_transaksi, $id_event, $id_member);
                                            $updateOk = $stmt_update->execute();
                                            $stmt_update->close();

                                            if ($updateOk) {
                                                $keterangan = "success";
                                                $code = 200;
                                            } else {
                                                $keterangan = "Terjadi Kesalahan Pada Saat Update Data Ke Transaksi Pada Database Peserta";
                                            }
                                        } else {
                                            $keterangan = "Terjadi Kesalahan Pada Saat Insert Data Transaksi";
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
