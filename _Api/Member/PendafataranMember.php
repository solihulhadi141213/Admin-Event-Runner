
<?php
// Koneksi
include "../../_Config/Connection.php";
include "../../_Config/GlobalFunction.php";
include "../../_Config/SettingGeneral.php";
include "../../_Config/SettingEmail.php";

// Time Zone
date_default_timezone_set("Asia/Jakarta");
$now = date('Y-m-d H:i:s');
$service_name = "Pendaftaran Member";

// Setting default response
$code = 201;
$keterangan = "Terjadi kesalahan";
$metadata = [];

// Inisialisasi variabel validasi
$ValidasiKelengkapan = "Valid";
$ValidasiJumlahKarakter = "Valid";
$ValidasiTipeData = "Valid";
$ValidasiDuplikatData = "Valid";

// Inisialisasi statement
$stmtToken = null;
$stmtInsert = null;

// Validasi Metode Pengiriman Data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $keterangan = "Metode Pengiriman Data Hanya Boleh Menggunakan POST";

} else {

    try {

        // Variabel Header
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $headers = array_change_key_case($headers, CASE_LOWER);

        // Decode JSON Data
        $raw = file_get_contents('php://input');
        $Tangkap = json_decode($raw, true);

        // Validasi Format JSON
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($Tangkap)) {

            $ValidasiKelengkapan = "Format JSON Tidak Valid";

        } else {

            // Validasi x-token
            if (
                !isset($headers['x-token']) ||
                trim((string)$headers['x-token']) === ''
            ) {

                $ValidasiKelengkapan = "x-token Tidak Boleh Kosong";

            } elseif (
                !isset($Tangkap['nama']) ||
                !is_string($Tangkap['nama']) ||
                trim($Tangkap['nama']) === ''
            ) {

                $ValidasiKelengkapan = "Nama Tidak Boleh Kosong";

            } elseif (
                !isset($Tangkap['kontak']) ||
                !is_string($Tangkap['kontak']) ||
                trim($Tangkap['kontak']) === ''
            ) {

                $ValidasiKelengkapan = "Kontak Tidak Boleh Kosong";

            } elseif (
                !isset($Tangkap['email']) ||
                !is_string($Tangkap['email']) ||
                trim($Tangkap['email']) === ''
            ) {

                $ValidasiKelengkapan = "Email Tidak Boleh Kosong";

            } elseif (
                !isset($Tangkap['password']) ||
                !is_string($Tangkap['password']) ||
                $Tangkap['password'] === ''
            ) {

                $ValidasiKelengkapan = "Password Tidak Boleh Kosong";

            } elseif (
                !isset($Tangkap['id_wilayah']) ||
                !is_string($Tangkap['id_wilayah']) ||
                trim($Tangkap['id_wilayah']) === ''
            ) {

                $ValidasiKelengkapan = "Wilayah Administrasi Tidak Boleh Kosong";

            } else {

                $ValidasiKelengkapan = "Valid";

            }
        }

        if ($ValidasiKelengkapan !== "Valid") {

            $keterangan = $ValidasiKelengkapan;

        } else {

            // Validasi panjang karakter
            if (strlen($Tangkap['nama']) > 100) {

                $ValidasiJumlahKarakter = 'Nama tidak boleh lebih dari 100 karakter.';

            } elseif (strlen($Tangkap['kontak']) > 20) {

                $ValidasiJumlahKarakter = 'Kontak tidak boleh lebih dari 20 karakter.';

            } elseif (strlen($Tangkap['email']) > 100) {

                $ValidasiJumlahKarakter = 'Email tidak boleh lebih dari 100 karakter.';

            } elseif (strlen($Tangkap['password']) > 20) {

                $ValidasiJumlahKarakter = 'Password tidak boleh lebih dari 20 karakter.';

            } elseif (
                isset($Tangkap['kode_pos']) &&
                !is_string($Tangkap['kode_pos'])
            ) {

                $ValidasiJumlahKarakter = 'Format kode pos tidak valid.';

            } elseif (
                isset($Tangkap['kode_pos']) &&
                strlen($Tangkap['kode_pos']) > 10
            ) {

                $ValidasiJumlahKarakter = 'Kode pos tidak boleh lebih dari 10 karakter.';

            } elseif (
                isset($Tangkap['rt_rw']) &&
                !is_string($Tangkap['rt_rw'])
            ) {

                $ValidasiJumlahKarakter = 'Format RT/RW tidak valid.';

            } elseif (
                isset($Tangkap['rt_rw']) &&
                strlen($Tangkap['rt_rw']) > 50
            ) {

                $ValidasiJumlahKarakter = 'RT/RW tidak boleh lebih dari 50 karakter.';

            } else {

                $ValidasiJumlahKarakter = "Valid";

            }

            if ($ValidasiJumlahKarakter !== "Valid") {

                $keterangan = $ValidasiJumlahKarakter;

            } else {

                // Validasi Tipe Data
                if (!preg_match("/^[a-zA-Z\s]+$/", $Tangkap['nama'])) {

                    $ValidasiTipeData = 'Nama hanya boleh huruf dan spasi.';

                } elseif (!ctype_digit($Tangkap['kontak'])) {

                    $ValidasiTipeData = 'Kontak hanya boleh angka.';

                } elseif (!ctype_alnum($Tangkap['password'])) {

                    $ValidasiTipeData = 'Password hanya boleh huruf dan angka.';

                } elseif (
                    !empty($Tangkap['kode_pos']) &&
                    !ctype_alnum($Tangkap['kode_pos'])
                ) {

                    $ValidasiTipeData = 'Kode pos hanya boleh angka.';

                } else {

                    $ValidasiTipeData = "Valid";

                }

                if ($ValidasiTipeData !== "Valid") {

                    $keterangan = $ValidasiTipeData;

                } else {

                    // Buat Variabel
                    $xtoken = validateAndSanitizeInput($headers['x-token']);
                    $nama = validateAndSanitizeInput($Tangkap['nama']);
                    $kontak = validateAndSanitizeInput($Tangkap['kontak']);
                    $email = validateAndSanitizeInput($Tangkap['email']);
                    $password = validateAndSanitizeInput($Tangkap['password']);
                    $id_wilayah = validateAndSanitizeInput($Tangkap['id_wilayah']);

                    $kode_pos = isset($Tangkap['kode_pos'])
                        ? validateAndSanitizeInput($Tangkap['kode_pos'])
                        : "";

                    $rt_rw = isset($Tangkap['rt_rw'])
                        ? validateAndSanitizeInput($Tangkap['rt_rw'])
                        : "";

                    $id_member = bin2hex(random_bytes(16));
                    $email_validation = GenerateToken(9);
                    $sumber = "Website";
                    $datetime = date('Y-m-d H:i:s');

                    $password = password_hash($password, PASSWORD_DEFAULT);
                    $status = "Pending";
                    $foto = "";

                    // Validasi x-token menggunakan prepared statements
                    $queryToken = "SELECT * FROM api_session WHERE xtoken = ?";

                    $stmtToken = $Conn->prepare($queryToken);
                    $stmtToken->bind_param("s", $xtoken);
                    $stmtToken->execute();

                    $resultToken = $stmtToken->get_result();
                    $DataValidasiToken = $resultToken->fetch_assoc();

                    $resultToken->free();
                    $stmtToken->close();
                    $stmtToken = null;

                    if ($DataValidasiToken) {

                        $datetime_creat = $DataValidasiToken['datetime_creat'];
                        $datetime_expired = $DataValidasiToken['datetime_expired'];

                        // Cek Token Apakah Masih Berlaku
                        if (
                            $now >= $datetime_creat &&
                            $now <= $datetime_expired
                        ) {

                            $id_api_session = $DataValidasiToken['id_api_session'];
                            $id_setting_api_key = $DataValidasiToken['id_setting_api_key'];

                            $title_api_key = GetDetailData(
                                $Conn,
                                'setting_api_key',
                                'id_setting_api_key',
                                $id_setting_api_key,
                                'title_api_key'
                            );

                            // VALIDASI DUPLIKAT
                            $DuplikasiEmail = GetDetailData(
                                $Conn,
                                'member',
                                'email',
                                $email,
                                'id_member'
                            );

                            if (!empty($DuplikasiEmail)) {

                                $ValidasiDuplikatData = 'Email sudah terdaftar.';

                            } else {

                                $DuplikasiKontak = GetDetailData(
                                    $Conn,
                                    'member',
                                    'kontak',
                                    $kontak,
                                    'id_member'
                                );

                                if (!empty($DuplikasiKontak)) {

                                    $ValidasiDuplikatData = 'Kontak sudah terdaftar.';

                                } else {

                                    $ValidasiDuplikatData = "Valid";

                                }
                            }

                            if ($ValidasiDuplikatData !== "Valid") {

                                $keterangan = $ValidasiDuplikatData;

                            } else {

                                // Validasi id_wilayah
                                $kategori_wilayah = GetDetailData(
                                    $Conn,
                                    'wilayah',
                                    'id_wilayah',
                                    $id_wilayah,
                                    'kategori'
                                );

                                if ($kategori_wilayah !== "desa") {

                                    $keterangan = "ID Wilayah Tidak Valid";

                                } else {

                                    $provinsi = GetDetailData(
                                        $Conn,
                                        'wilayah',
                                        'id_wilayah',
                                        $id_wilayah,
                                        'propinsi'
                                    );

                                    $kabupaten = GetDetailData(
                                        $Conn,
                                        'wilayah',
                                        'id_wilayah',
                                        $id_wilayah,
                                        'kabupaten'
                                    );

                                    $kecamatan = GetDetailData(
                                        $Conn,
                                        'wilayah',
                                        'id_wilayah',
                                        $id_wilayah,
                                        'kecamatan'
                                    );

                                    $desa = GetDetailData(
                                        $Conn,
                                        'wilayah',
                                        'id_wilayah',
                                        $id_wilayah,
                                        'desa'
                                    );

                                    // Simpan Data Ke Database
                                    $queryInsert = "INSERT INTO member (
                                        id_member,
                                        nama,
                                        kontak,
                                        email,
                                        email_validation,
                                        password,
                                        provinsi,
                                        kabupaten,
                                        kecamatan,
                                        desa,
                                        kode_pos,
                                        rt_rw,
                                        datetime,
                                        status,
                                        sumber,
                                        foto
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                                    $stmtInsert = $Conn->prepare($queryInsert);

                                    $stmtInsert->bind_param(
                                        "ssssssssssssssss",
                                        $id_member,
                                        $nama,
                                        $kontak,
                                        $email,
                                        $email_validation,
                                        $password,
                                        $provinsi,
                                        $kabupaten,
                                        $kecamatan,
                                        $desa,
                                        $kode_pos,
                                        $rt_rw,
                                        $datetime,
                                        $status,
                                        $sumber,
                                        $foto
                                    );

                                    if ($stmtInsert->execute()) {

                                        // Kirim Email
                                        $pesan = <<<HTML
<html>
<head>
    <title>Verifikasi Akun</title>
</head>
<body>
    <p>
        Kepada Yth.<br> $nama,
    </p>
    <p>Berikut ini adalah kode verifikasi yang bisa anda gunakan untuk melakukan validasi akun member yang sudah anda buat.</p>
    <p>Kode Verifikasi: <strong>$email_validation</strong></p>
    <p>Apabila anda terlanjur sudah meninggalkan halaman verifikasi akun pada saat pertama kali, silahkan lakukan login dan buka tautan verifikasi pada halaman profil anda</p>
    <p>Jika anda masih mengalami kesulitan, silahkan hubungi kami melalui kontak yang tersedia.</p>
    <p>Terima kasih atas kepercayaan Anda.</p>
</body>
</html>
HTML;

                                        // Inisialisasi cURL
                                        $ch = curl_init();

                                        if ($ch === false) {
                                            throw new RuntimeException("Gagal menginisialisasi cURL");
                                        }

                                        $curlHeaders = [
                                            'Content-Type: Application/JSON',
                                            'Accept: Application/JSON'
                                        ];

                                        $arr = [
                                            "subjek" => "Validasi Email",
                                            "email_asal" => $email_gateway,
                                            "password_email_asal" => $password_gateway,
                                            "url_provider" => $url_provider,
                                            "nama_pengirim" => $nama_pengirim,
                                            "email_tujuan" => $email,
                                            "nama_tujuan" => $nama,
                                            "pesan" => $pesan,
                                            "port" => $port_gateway
                                        ];

                                        $json = json_encode($arr);

                                        if ($json === false) {
                                            throw new RuntimeException("Gagal membuat JSON email");
                                        }

                                        curl_setopt($ch, CURLOPT_URL, $url_service);
                                        curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);
                                        curl_setopt($ch, CURLOPT_TIMEOUT, 1000);
                                        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
                                        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
                                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                                        $content = curl_exec($ch);
                                        $err = curl_error($ch);

                                        // PHP 8.5: curl_close() tidak diperlukan

                                        if ($content === false) {
                                            $get = null;
                                        } else {
                                            $get = json_decode($content, true);
                                        }

                                        // Buat Metadata
                                        $metadata = [
                                            "id_member" => $id_member,
                                            "nama" => $nama,
                                            "kontak" => $kontak,
                                            "email" => $email,
                                            "provinsi" => $provinsi,
                                            "kabupaten" => $kabupaten,
                                            "kecamatan" => $kecamatan,
                                            "desa" => $desa,
                                            "kode_pos" => $kode_pos,
                                            "rt_rw" => $rt_rw,
                                            "datetime" => $datetime,
                                            "status" => $status,
                                            "sumber" => $sumber
                                        ];

                                        // Menyimpan Log
                                        $SimpanLog = insertLogApi(
                                            $Conn,
                                            $id_setting_api_key,
                                            $title_api_key,
                                            $service_name,
                                            200,
                                            "success",
                                            $now
                                        );

                                        if ($SimpanLog !== "Success") {

                                            $keterangan = "Gagal Menyimpan Log Service";
                                            $code = 201;

                                        } else {

                                            $keterangan = "success";
                                            $code = 200;

                                        }

                                    } else {

                                        $keterangan = "Terjadi kesalahan pada saat menyimpan data ke database";

                                    }

                                    // Tutup statement insert
                                    $stmtInsert->close();
                                    $stmtInsert = null;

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

    } catch (Throwable $e) {

        $keterangan = "Terjadi kesalahan sistem: " . $e->getMessage();
        $code = 500;

    } finally {

        // Pengamanan penutupan statement jika terjadi error
        if ($stmtToken instanceof mysqli_stmt) {
            $stmtToken->close();
        }

        if ($stmtInsert instanceof mysqli_stmt) {
            $stmtInsert->close();
        }

    }
}

// Menyiapkan respons
$response = [
    "message" => $keterangan,
    "code" => $code
];

$Array = [
    "response" => $response,
    "metadata" => $metadata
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

echo json_encode(
    $Array,
    JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
);

exit();
