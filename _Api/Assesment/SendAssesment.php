<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');
    $service_name = "Kirim Assesment";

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

                if (!isset($Tangkap['id_event'])) {
                    $keterangan = "ID Event Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_event_peserta'])) {
                    $keterangan = "ID Peserta Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['id_event_assesment_form'])) {
                    $keterangan = "ID Assesment Form Tidak Boleh Kosong";
                } elseif (!isset($Tangkap['form_value'])) {
                    $keterangan = "Nilai/Isi Form Tidak Boleh Kosong";
                } else {
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $id_event_peserta = validateAndSanitizeInput($Tangkap['id_event_peserta']);
                    $id_event = validateAndSanitizeInput($Tangkap['id_event']);
                    $id_event_assesment_form = validateAndSanitizeInput($Tangkap['id_event_assesment_form']);
                    $form_value = $Tangkap['form_value'];

                    if (strlen((string)$Tangkap['id_event']) > 36) {
                        $keterangan = 'ID Event Tidak Valid Karena Terlalu Panjang';
                    } elseif (strlen((string)$Tangkap['id_event_assesment_form']) > 36) {
                        $keterangan = 'ID Assesment Form Tidak Valid Karena Terlalu Panjang';
                    } else {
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

                                // Ambil data event dalam 1 query (menggantikan 3 GetDetailData)
                                $stmtEvent = $Conn->prepare("SELECT id_event, mulai_pendaftaran, selesai_pendaftaran FROM event WHERE id_event = ? LIMIT 1");
                                $stmtEvent->bind_param("s", $id_event);
                                $stmtEvent->execute();
                                $DataEvent = $stmtEvent->get_result()->fetch_assoc();
                                $stmtEvent->close();

                                if (empty($DataEvent['id_event'])) {
                                    $keterangan = "ID Event Tidak Valid";
                                } else {
                                    // Ambil data form assesment dalam 1 query (menggantikan 3 GetDetailData)
                                    $stmtForm = $Conn->prepare("SELECT id_event, form_type, alternatif FROM event_assesment_form WHERE id_event_assesment_form = ? LIMIT 1");
                                    $stmtForm->bind_param("s", $id_event_assesment_form);
                                    $stmtForm->execute();
                                    $DataForm = $stmtForm->get_result()->fetch_assoc();
                                    $stmtForm->close();

                                    if (empty($DataForm['id_event'])) {
                                        $keterangan = "ID Assesment Form Tidak Valid";
                                    } elseif ($DataForm['id_event'] !== $DataEvent['id_event']) {
                                        $keterangan = "ID Pada Assesment Form Tidak Sesuai Dengan Event";
                                    } else {
                                        $mulai_pendaftaran = $DataEvent['mulai_pendaftaran'];
                                        $selesai_pendaftaran = $DataEvent['selesai_pendaftaran'];

                                        if ($now < $mulai_pendaftaran) {
                                            $keterangan = "Pendaftaran Event Tersebut Belum Dimulai";
                                        } elseif ($now > $selesai_pendaftaran) {
                                            $keterangan = "Pendaftaran Event Tersebut Sudah Berakhir";
                                        } else {
                                            $form_type = $DataForm['form_type'] ?? '';
                                            $alternatif = $DataForm['alternatif'] ?? '';

                                            // Validasi peserta
                                            $QryPeserta = $Conn->prepare("SELECT id_event_peserta FROM event_peserta WHERE id_event = ? AND id_event_peserta = ? LIMIT 1");
                                            $QryPeserta->bind_param("ss", $id_event, $id_event_peserta);
                                            $QryPeserta->execute();
                                            $DataPeserta = $QryPeserta->get_result()->fetch_assoc();
                                            $QryPeserta->close();

                                            if (empty($DataPeserta['id_event_peserta'])) {
                                                $keterangan = "ID Peserta Tidak Ditemukan";
                                            } else {
                                                $id_event_peserta = $DataPeserta['id_event_peserta'];

                                                // Cek data assesment lama sekaligus ambil assesment_value & status_assesment (menggantikan 2 GetDetailData)
                                                $QryAssesment = $Conn->prepare(
                                                    "SELECT id_event_assesment, assesment_value, status_assesment
                                                     FROM event_assesment
                                                     WHERE id_event_assesment_form = ? AND id_event_peserta = ?
                                                     LIMIT 1"
                                                );
                                                $QryAssesment->bind_param("ss", $id_event_assesment_form, $id_event_peserta);
                                                $QryAssesment->execute();
                                                $DataAssesment = $QryAssesment->get_result()->fetch_assoc();
                                                $QryAssesment->close();

                                                $id_event_assesment = $DataAssesment['id_event_assesment'] ?? "";
                                                $old_assesment_value = $DataAssesment['assesment_value'] ?? "";
                                                $old_status_assesment = $DataAssesment['status_assesment'] ?? "";

                                                // Validasi tipe form
                                                $ValidasiFormValue = "Valid";
                                                if ($form_type === "file_foto" || $form_type === "file_pdf") {
                                                    $decoded_image = base64_decode((string)$form_value, true);
                                                    if ($decoded_image === false) {
                                                        $ValidasiFormValue = "Base 64 Image Tidak Valid";
                                                    } else {
                                                        $max_size = 5 * 1024 * 1024;
                                                        if (strlen($decoded_image) > $max_size) {
                                                            $ValidasiFormValue = "File Terlalu Besar (Maksimal 5 Mb)";
                                                        } else {
                                                            // Gunakan objek finfo (kompatibel PHP 8.5 tanpa finfo_close)
                                                            $finfo = new finfo(FILEINFO_MIME_TYPE);
                                                            $mime_type = trim((string)$finfo->buffer($decoded_image));
                                                            $mime_type_list = ($form_type === "file_foto")
                                                                ? ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']
                                                                : ['application/pdf'];

                                                            if (!in_array($mime_type, $mime_type_list, true)) {
                                                                $ValidasiFormValue = "Tipe File Tidak Valid";
                                                            } else {
                                                                $extension = match ($mime_type) {
                                                                    'image/jpeg' => '.jpeg',
                                                                    'image/jpg' => '.jpg',
                                                                    'image/png' => '.png',
                                                                    'image/gif' => '.gif',
                                                                    'application/pdf' => '.pdf',
                                                                    default => '',
                                                                };
                                                                $newFileName = bin2hex(random_bytes(16)) . $extension;
                                                                $uploadPath = '../../assets/img/Assesment/' . $newFileName;
                                                                if (file_put_contents($uploadPath, $decoded_image) !== false) {
                                                                    // Hapus file lama jika ada
                                                                    if (!empty($id_event_assesment) && !empty($old_assesment_value)) {
                                                                        $old_path = '../../assets/img/Assesment/' . $old_assesment_value;
                                                                        if (is_file($old_path)) {
                                                                            unlink($old_path);
                                                                        }
                                                                    }
                                                                    $form_value = $newFileName;
                                                                } else {
                                                                    $ValidasiFormValue = "Terjadi kesalahan saat upload file Foto";
                                                                }
                                                            }
                                                        }
                                                    }
                                                } elseif ($form_type === "radio" || $form_type === "select_option") {
                                                    $alternatif_list = json_decode((string)$alternatif, true);
                                                    $ValueMatching = 0;
                                                    $AlternatifListString = [];
                                                    if (is_array($alternatif_list)) {
                                                        foreach ($alternatif_list as $alternatif_list_arr) {
                                                            if (($alternatif_list_arr['value'] ?? null) == $form_value) {
                                                                $ValueMatching++;
                                                            }
                                                            $AlternatifListString[] = $alternatif_list_arr['value'] ?? '';
                                                        }
                                                    }
                                                    if ($ValueMatching === 0) {
                                                        $ValidasiFormValue = "Data Yang Anda Kirim Tidak Ada pada Alternatif " . json_encode($AlternatifListString);
                                                    }
                                                } elseif ($form_type === "checkbox") {
                                                    $alternatif_array = json_decode((string)$alternatif, true);
                                                    $alt_arry = [];
                                                    if (is_array($alternatif_array)) {
                                                        foreach ($alternatif_array as $alternatif_list) {
                                                            $alt_arry[] = $alternatif_list['value'] ?? '';
                                                        }
                                                    }
                                                    $ValueInvalid = 0;
                                                    $form_value_array = [];
                                                    if (is_array($form_value)) {
                                                        foreach ($form_value as $form_value_list) {
                                                            if (!in_array(trim((string)$form_value_list), $alt_arry, true)) {
                                                                $ValueInvalid++;
                                                            } else {
                                                                $form_value_array[] = $form_value_list;
                                                            }
                                                        }
                                                    } else {
                                                        $ValueInvalid = 1;
                                                    }
                                                    if ($ValueInvalid > 0) {
                                                        $ValidasiFormValue = "Terdapat $ValueInvalid data yang tidak ada pada " . json_encode($alt_arry);
                                                    } else {
                                                        $form_value = json_encode($form_value_array);
                                                    }
                                                } elseif ($form_type === "text") {
                                                    if (strlen((string)$form_value) > 100) {
                                                        $ValidasiFormValue = "Data Yang Anda Kirim Tidak Boleh Lebih Dari 100 Karakter";
                                                    }
                                                } elseif ($form_type === "textarea") {
                                                    if (strlen((string)$form_value) > 500) {
                                                        $ValidasiFormValue = "Data Yang Anda Kirim Tidak Boleh Lebih Dari 500 Karakter";
                                                    }
                                                } else {
                                                    $ValidasiFormValue = "Tipe Form Tidak Diketahui";
                                                }

                                                if ($ValidasiFormValue !== "Valid") {
                                                    $keterangan = $ValidasiFormValue;
                                                } else {
                                                    $status_assesment = json_encode([
                                                        "status_assesment" => "Pending",
                                                        "komentar" => "",
                                                    ]);

                                                    if (empty($id_event_assesment)) {
                                                        // Insert data baru
                                                        $stmtSave = $Conn->prepare(
                                                            "INSERT INTO event_assesment (
                                                                id_event_assesment_form,
                                                                id_event_peserta,
                                                                assesment_value,
                                                                status_assesment
                                                            ) VALUES (?, ?, ?, ?)"
                                                        );
                                                        $stmtSave->bind_param("ssss", $id_event_assesment_form, $id_event_peserta, $form_value, $status_assesment);
                                                        $saveOk = $stmtSave->execute();
                                                        $stmtSave->close();

                                                        if ($saveOk) {
                                                            $SimpanLog = insertLogApi($Conn, $id_setting_api_key, $title_api_key, $service_name, 200, "success", $now);
                                                            if ($SimpanLog !== "Success") {
                                                                $keterangan = "Gagal Menyimpan Log Service";
                                                                $code = 201;
                                                            } else {
                                                                $keterangan = "success";
                                                                $code = 200;
                                                            }
                                                        } else {
                                                            $keterangan = "Terjadi kesalahan saat menyimpan ke database";
                                                        }
                                                    } else {
                                                        // Cek status sebelum update
                                                        $assesment_status_arry = json_decode((string)$old_status_assesment, true);
                                                        $status = $assesment_status_arry['status_assesment'] ?? '';

                                                        if ($status === "Valid") {
                                                            $keterangan = "Data Assesment Tidak Bisa Diubah Karena Sudah Selesai";
                                                        } else {
                                                            $stmtUpd = $Conn->prepare(
                                                                "UPDATE event_assesment
                                                                 SET assesment_value = ?, status_assesment = ?
                                                                 WHERE id_event_assesment = ?"
                                                            );
                                                            $stmtUpd->bind_param("sss", $form_value, $status_assesment, $id_event_assesment);
                                                            $updOk = $stmtUpd->execute();
                                                            $stmtUpd->close();

                                                            if ($updOk) {
                                                                $SimpanLog = insertLogApi($Conn, $id_setting_api_key, $title_api_key, $service_name, 200, "success", $now);
                                                                if ($SimpanLog !== "Success") {
                                                                    $keterangan = "Gagal Menyimpan Log Service";
                                                                    $code = 201;
                                                                } else {
                                                                    $keterangan = "success";
                                                                    $code = 200;
                                                                }
                                                            } else {
                                                                $keterangan = 'Terjadi kesalahan pada saat update data pada database!.';
                                                            }
                                                        }
                                                    }
                                                }
                                            }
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
