<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now          = date('Y-m-d H:i:s');
    $service_name = "List Merchandise";

    // Setting default response
    $code       = 201;
    $keterangan = "Terjadi kesalahan";
    $metadata   = [];

    // Validasi Metode Pengiriman Data
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan GET";
    } else {
        try {
            $headers = getallheaders();

            if (!isset($headers['x-token'])) {
                $keterangan = "x-token Tidak Boleh Kosong";
            } else {
                $xtoken = validateAndSanitizeInput($headers['x-token']);

                // Validasi x-token: sekaligus ambil title_api_key via JOIN
                $stmt = $Conn->prepare(
                    "SELECT a.id_api_session, a.id_setting_api_key, a.datetime_creat, a.datetime_expired,
                            k.title_api_key
                     FROM api_session a
                     LEFT JOIN setting_api_key k ON k.id_setting_api_key = a.id_setting_api_key
                     WHERE a.xtoken = ?"
                );
                $stmt->bind_param("s", $xtoken);
                $stmt->execute();
                $DataValidasiToken = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($DataValidasiToken) {
                    $datetime_creat   = $DataValidasiToken['datetime_creat'];
                    $datetime_expired = $DataValidasiToken['datetime_expired'];

                    if ($now >= $datetime_creat && $now <= $datetime_expired) {
                        $id_api_session     = $DataValidasiToken['id_api_session'];
                        $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                        $title_api_key      = $DataValidasiToken['title_api_key'] ?? '';

                        // --- Whitelist OrderBy dan ShortBy untuk mencegah SQL injection ---
                        $allowedOrderBy = ['id_barang', 'nama_barang', 'harga', 'stok', 'datetime', 'updatetime'];
                        $allowedShortBy = ['ASC', 'DESC'];

                        $OrderBy = in_array($_GET['OrderBy'] ?? '', $allowedOrderBy)
                            ? $_GET['OrderBy']
                            : 'id_barang';
                        $ShortBy = in_array(strtoupper($_GET['ShortBy'] ?? ''), $allowedShortBy)
                            ? strtoupper($_GET['ShortBy'])
                            : 'DESC';

                        // --- Paging ---
                        $limit = !empty($_GET['limit']) ? (int) $_GET['limit'] : 0;
                        $page  = !empty($_GET['page'])  ? (int) $_GET['page']  : 1;
                        $posisi = ($page - 1) * $limit;

                        // Hitung jumlah data dengan COUNT (lebih efisien dari num_rows)
                        $stmtJumlah = $Conn->prepare("SELECT COUNT(*) AS total FROM barang");
                        $stmtJumlah->execute();
                        $jumlah_data = (int) $stmtJumlah->get_result()->fetch_assoc()['total'];
                        $stmtJumlah->close();

                        $jumlah_halaman = ($limit > 0) ? (int) ceil($jumlah_data / $limit) : 1;

                        // --- Query list barang (kolom eksplisit, whitelist ORDER) ---
                        if ($limit > 0) {
                            $QryBarang = $Conn->prepare(
                                "SELECT id_barang, nama_barang, kategori, satuan, harga, stok,
                                        dimensi, varian, foto, datetime, updatetime
                                 FROM barang ORDER BY $OrderBy $ShortBy LIMIT ?, ?"
                            );
                            $QryBarang->bind_param("ii", $posisi, $limit);
                        } else {
                            $QryBarang = $Conn->prepare(
                                "SELECT id_barang, nama_barang, kategori, satuan, harga, stok,
                                        dimensi, varian, foto, datetime, updatetime
                                 FROM barang ORDER BY $OrderBy $ShortBy"
                            );
                        }
                        $QryBarang->execute();
                        $ResultBarang = $QryBarang->get_result();
                        $QryBarang->close();

                        $list_barang = [];
                        while ($DataBarang = $ResultBarang->fetch_assoc()) {
                            $foto = $DataBarang['foto'];
                            $image_path = !empty($foto)
                                ? "$base_url/_Api/Merchandise/ImageProxy.php?foto=$foto"
                                : "$base_url/assets/img/No-Image.png";

                            $dimensi     = json_decode($DataBarang['dimensi'], true);
                            $varian_arry = json_decode($DataBarang['varian'], true) ?? [];

                            $varian_data = [];
                            foreach ($varian_arry as $varian_list) {
                                $path_foto_varian = !empty($varian_list['foto_varian'])
                                    ? "$base_url/_Api/Merchandise/ImageProxy.php?foto={$varian_list['foto_varian']}"
                                    : "$base_url/assets/img/No-Image.png";

                                $varian_data[] = [
                                    "id_varian"         => $varian_list['id_varian']         ?? "",
                                    "foto_varian"       => $path_foto_varian,
                                    "nama_varian"       => $varian_list['nama_varian']       ?? "",
                                    "stok_varian"       => $varian_list['stok_varian']       ?? "",
                                    "harga_varian"      => $varian_list['harga_varian']      ?? "",
                                    "keterangan_varian" => $varian_list['keterangan_varian'] ?? "",
                                ];
                            }

                            $list_barang[] = [
                                "id_barang"   => $DataBarang['id_barang'],
                                "nama_barang" => $DataBarang['nama_barang'],
                                "kategori"    => $DataBarang['kategori'],
                                "satuan"      => $DataBarang['satuan'],
                                "harga"       => $DataBarang['harga'],
                                "stok"        => $DataBarang['stok'],
                                "dimensi"     => $dimensi,
                                "varian"      => $varian_data,
                                "datetime"    => $DataBarang['datetime'],
                                "updatetime"  => $DataBarang['updatetime'],
                                "image"       => $image_path,
                            ];
                        }

                        $metadata = [
                            "jumlah_data"    => $jumlah_data,
                            "jumlah_halaman" => $jumlah_halaman,
                            "page"           => $page,
                            "limit"          => $limit,
                            "list_barang"    => $list_barang,
                        ];

                        // Simpan Log
                        $SimpanLog = insertLogApi($Conn, $id_setting_api_key, $title_api_key, $service_name, 200, "success", $now);
                        if ($SimpanLog !== "Success") {
                            $keterangan = "Gagal Menyimpan Log Service";
                            $code = 201;
                        } else {
                            $keterangan = "success";
                            $code = 200;
                        }
                    } else {
                        $keterangan = "X-Token Yang Digunakan Sudah Tidak Berlaku";
                    }
                } else {
                    $keterangan = "X-Token Yang Digunakan Tidak Valid";
                }
            }
        } catch (Exception $e) {
            $keterangan = "Terjadi kesalahan sistem: " . $e->getMessage();
            $code = 500;
        }
    }

    // Menyiapkan respons
    $response = ["message" => $keterangan, "code" => $code];
    $Array    = ["response" => $response, "metadata" => $metadata ?? []];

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
