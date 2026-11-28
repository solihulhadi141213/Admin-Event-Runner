<?php
    // Koneksi
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/SettingGeneral.php";

    // Time Zone
    date_default_timezone_set("Asia/Jakarta");
    $now          = date('Y-m-d H:i:s');
    $service_name = "Detail Merchandise";

    // Setting default response
    $code        = 201;
    $keterangan  = "Terjadi kesalahan";
    $metadata    = [];

    // Validasi Metode Pengiriman Data
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan GET";
    } else {
        try {
            // Tangkap Header
            $headers = getallheaders();

            // Validasi x-token tidak boleh kosong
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
                    $datetime_creat    = $DataValidasiToken['datetime_creat'];
                    $datetime_expired  = $DataValidasiToken['datetime_expired'];

                    // Cek Token Apakah Masih Berlaku
                    if ($now >= $datetime_creat && $now <= $datetime_expired) {
                        $id_api_session    = $DataValidasiToken['id_api_session'];
                        $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];
                        $title_api_key     = $DataValidasiToken['title_api_key'] ?? '';

                        if (empty($_GET['id'])) {
                            $keterangan = "ID Merchandise Tidak Boleh Kosong!";
                        } else {
                            $id_barang = validateAndSanitizeInput($_GET['id']);

                            // Ambil data barang dengan kolom eksplisit
                            $stmt = $Conn->prepare(
                                "SELECT id_barang, nama_barang, kategori, satuan, harga, stok,
                                        dimensi, deskripsi, foto, varian, marketplace, datetime, updatetime
                                 FROM barang WHERE id_barang = ?"
                            );
                            $stmt->bind_param("s", $id_barang);
                            $stmt->execute();
                            $DataBarang = $stmt->get_result()->fetch_assoc();
                            $stmt->close();

                            if (empty($DataBarang)) {
                                $keterangan = "ID Merchandise Tidak Valid";
                            } else {
                                $id_barang   = $DataBarang['id_barang'];
                                $nama_barang = $DataBarang['nama_barang'];
                                $kategori    = $DataBarang['kategori'];
                                $satuan      = $DataBarang['satuan'];
                                $harga       = $DataBarang['harga'];
                                $stok        = $DataBarang['stok'];
                                $dimensi     = $DataBarang['dimensi'];
                                $deskripsi   = $DataBarang['deskripsi'];
                                $foto        = $DataBarang['foto'];
                                $varian      = $DataBarang['varian'];
                                $marketplace = $DataBarang['marketplace'];
                                $datetime    = $DataBarang['datetime'];
                                $updatetime  = $DataBarang['updatetime'];

                                // Path gambar utama
                                $image_path = !empty($foto)
                                    ? "$base_url/_Api/Merchandise/ImageProxy.php?foto=$foto"
                                    : "$base_url/assets/img/no_image.jpg";

                                // Decode JSON
                                $dimensi     = json_decode($dimensi, true);
                                $varian_arry = json_decode($varian, true) ?? [];

                                // Bangun data varian
                                $varian_data = [];
                                foreach ($varian_arry as $varian_list) {
                                    $path_foto_varian = !empty($varian_list['foto_varian'])
                                        ? "$base_url/_Api/Merchandise/ImageProxy.php?foto={$varian_list['foto_varian']}"
                                        : "$base_url/assets/img/no_image.jpg";

                                    $varian_data[] = [
                                        "id_varian"          => $varian_list['id_varian']          ?? "",
                                        "foto_varian"        => $path_foto_varian,
                                        "nama_varian"        => $varian_list['nama_varian']        ?? "",
                                        "stok_varian"        => $varian_list['stok_varian']        ?? "",
                                        "harga_varian"       => $varian_list['harga_varian']       ?? "",
                                        "keterangan_varian"  => $varian_list['keterangan_varian']  ?? "",
                                    ];
                                }

                                // Decode marketplace
                                $marketplace = !empty($marketplace)
                                    ? json_decode($marketplace, true)
                                    : "";

                                $metadata = [
                                    "id_barang"   => $id_barang,
                                    "nama_barang" => $nama_barang,
                                    "kategori"    => $kategori,
                                    "deskripsi"   => $deskripsi,
                                    "satuan"      => $satuan,
                                    "harga"       => $harga,
                                    "stok"        => $stok,
                                    "dimensi"     => $dimensi,
                                    "datetime"    => $datetime,
                                    "updatetime"  => $updatetime,
                                    "varian"      => $varian_data,
                                    "marketplace" => $marketplace,
                                    "image"       => $image_path,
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
                            }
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
