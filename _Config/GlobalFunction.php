<?php
    /**
     * Menghasilkan token acak alfanumerik dengan panjang tertentu secara aman (CSPRNG).
     *
     * @param int $length Panjang token yang diinginkan.
     * @return string Token acak.
     */
    function GenerateToken($length) {
        $length = (int)$length;
        if ($length <= 0) {
            return "";
        }

        $token = "";
        $codeAlphabet = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789";
        $max = strlen($codeAlphabet);

        for ($i = 0; $i < $length; $i++) {
            $token .= $codeAlphabet[random_int(0, $max - 1)];
        }

        return $token;
    }

    /**
     * Mengambil nilai satu kolom dari tabel berdasarkan parameter dan nilai tertentu menggunakan prepared statement.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @param string $Tabel Nama tabel.
     * @param string $Param Nama kolom kondisi WHERE.
     * @param mixed $Value Nilai parameter kondisi WHERE.
     * @param string $Colom Nama kolom yang akan diambil nilainya.
     * @return mixed Nilai kolom atau pesan error/string kosong jika tidak ditemukan.
     */
    function GetDetailData($Conn, $Tabel, $Param, $Value, $Colom) {
        if (empty($Conn)) {
            return "No Database Connection";
        }
        if (empty($Tabel)) {
            return "No Table Selected";
        }
        if (empty($Param)) {
            return "No Parameter Selected";
        }
        if (empty($Value)) {
            return "No Value Provided";
        }
        if (empty($Colom)) {
            return "No Column Selected";
        }

        // Escape nama tabel dan kolom untuk mencegah SQL Injection
        $Tabel = mysqli_real_escape_string($Conn, $Tabel);
        $Param = mysqli_real_escape_string($Conn, $Param);
        $Colom = mysqli_real_escape_string($Conn, $Colom);

        $Qry = $Conn->prepare("SELECT $Colom FROM $Tabel WHERE $Param = ?");
        if ($Qry === false) {
            return "Query Preparation Failed: " . $Conn->error;
        }

        $Qry->bind_param("s", $Value);

        if (!$Qry->execute()) {
            $error = $Qry->error;
            $Qry->close();
            return "Query Execution Failed: " . $error;
        }

        $Result = $Qry->get_result();
        $Data = $Result->fetch_assoc();
        $Qry->close();

        if (empty($Data[$Colom])) {
            return "";
        }
        return $Data[$Colom];
    }

    /**
     * Mengambil nama wilayah (Propinsi, Kabupaten, Kecamatan, atau desa) berdasarkan kategori dan ID wilayah.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @param string $TabelWilayah Nama tabel wilayah.
     * @param string $Kategori Kategori wilayah ('Propinsi', 'Kabupaten', 'Kecamatan', 'desa').
     * @param mixed $id_wilayah ID wilayah yang dicari.
     * @return string Nama wilayah atau string kosong/pesan error.
     */
    function GetDetailWilayah($Conn, $TabelWilayah, $Kategori, $id_wilayah) {
        if (empty($Conn)) {
            return "No Database Connection";
        }
        if (empty($TabelWilayah)) {
            return "No Table Selected";
        }
        if (empty($Kategori)) {
            return "No Category Selected";
        }
        if (empty($id_wilayah)) {
            return "No ID Provided";
        }

        $TabelWilayah = mysqli_real_escape_string($Conn, $TabelWilayah);

        $Qry = $Conn->prepare("SELECT * FROM $TabelWilayah WHERE kategori = ? AND id_wilayah = ?");
        if ($Qry === false) {
            return "Query Preparation Failed: " . $Conn->error;
        }

        $Qry->bind_param("ss", $Kategori, $id_wilayah);

        if (!$Qry->execute()) {
            $error = $Qry->error;
            $Qry->close();
            return "Query Execution Failed: " . $error;
        }

        $Result = $Qry->get_result();
        $Data = $Result->fetch_assoc();
        $Qry->close();

        if ($Kategori == "Propinsi") {
            return empty($Data['propinsi']) ? "" : $Data['propinsi'];
        } elseif ($Kategori == "Kabupaten") {
            return empty($Data['kabupaten']) ? "" : $Data['kabupaten'];
        } elseif ($Kategori == "Kecamatan") {
            return empty($Data['kecamatan']) ? "" : $Data['kecamatan'];
        } elseif ($Kategori == "desa") {
            return empty($Data['desa']) ? "" : $Data['desa'];
        }
        return "";
    }

    /**
     * Memeriksa apakah pengguna (id_akses) memiliki izin terhadap kode fitur tertentu.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @param mixed $SessionIdAkses ID akses pengguna.
     * @param string $KodeFitur Kode fitur yang diperiksa.
     * @return string "Ada" jika memiliki izin, "Tidak Ada" jika tidak.
     */
    function IjinAksesSaya($Conn, $SessionIdAkses, $KodeFitur) {
        $stmt = $Conn->prepare("SELECT id_akses FROM akses_ijin WHERE id_akses = ? AND kode = ? LIMIT 1");
        if ($stmt === false) {
            return "Tidak Ada";
        }

        $stmt->bind_param("ss", $SessionIdAkses, $KodeFitur);
        if (!$stmt->execute()) {
            $stmt->close();
            return "Tidak Ada";
        }

        $result = $stmt->get_result();
        $DataParam = $result->fetch_assoc();
        $stmt->close();

        if (empty($DataParam['id_akses'])) {
            return "Tidak Ada";
        }
        return "Ada";
    }

    /**
     * Memeriksa apakah suatu entitas akses memiliki referensi fitur tertentu.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @param string $uuid_akses_entitas UUID entitas akses.
     * @param mixed $id_akses_fitur ID fitur akses.
     * @return string "Ada" jika fitur terdaftar pada entitas, "Tidak Ada" jika tidak.
     */
    function CekFiturEntitias($Conn, $uuid_akses_entitas, $id_akses_fitur) {
        $stmt = $Conn->prepare("SELECT id_akses_referensi FROM akses_referensi WHERE uuid_akses_entitas = ? AND id_akses_fitur = ? LIMIT 1");
        if ($stmt === false) {
            return "Tidak Ada";
        }

        $stmt->bind_param("ss", $uuid_akses_entitas, $id_akses_fitur);
        if (!$stmt->execute()) {
            $stmt->close();
            return "Tidak Ada";
        }

        $result = $stmt->get_result();
        $DataParam = $result->fetch_assoc();
        $stmt->close();

        if (empty($DataParam['id_akses_referensi'])) {
            return "Tidak Ada";
        }
        return "Ada";
    }

    /**
     * Mencatat aktivitas pengguna ke dalam tabel log menggunakan prepared statement.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @param mixed $id_akses ID akses pengguna.
     * @param string $datetime_log Waktu kejadian log.
     * @param string $kategori_log Kategori log.
     * @param string $deskripsi_log Deskripsi aktivitas log.
     * @return string "Success" jika berhasil, "Input Log Gagal" jika gagal.
     */
    function addLog($Conn, $id_akses, $datetime_log, $kategori_log, $deskripsi_log) {
        $stmt = $Conn->prepare("INSERT INTO log (id_akses, datetime_log, kategori_log, deskripsi_log) VALUES (?, ?, ?, ?)");
        if ($stmt === false) {
            return "Input Log Gagal";
        }

        $stmt->bind_param("ssss", $id_akses, $datetime_log, $kategori_log, $deskripsi_log);
        $exec = $stmt->execute();
        $stmt->close();

        if ($exec) {
            return "Success";
        }
        return "Input Log Gagal";
    }

    /**
     * Memeriksa apakah nilai tertentu ada pada parameter tertentu di dalam string JSON.
     *
     * @param string $jsonString String JSON berisi array objek/asosiatif.
     * @param mixed $type Nilai yang dicari.
     * @param string $parameter Kunci/parameter yang diperiksa di setiap elemen.
     * @return bool True jika ditemukan, false jika tidak.
     */
    function CheckParameterOnJson($jsonString, $type, $parameter) {
        $data = json_decode((string)$jsonString, true);
        if (!is_array($data)) {
            return false;
        }

        foreach ($data as $item) {
            if (isset($item[$parameter]) && $item[$parameter] === $type) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memvalidasi apakah string tidak mengandung tanda kutip tunggal (') atau ganda (").
     *
     * @param string $string String yang akan diperiksa.
     * @return bool True jika aman (tidak mengandung tanda kutip), false jika mengandung tanda kutip.
     */
    function ValidasiKutip($string) {
        $pola = "/['\"]/";
        if (preg_match($pola, (string)$string)) {
            return false;
        }
        return true;
    }

    /**
     * Memvalidasi apakah string hanya berisi karakter angka (0-9).
     *
     * @param string $string String yang akan diperiksa.
     * @return int|false 1 jika hanya angka, 0 jika tidak, false jika terjadi error.
     */
    function ValidasiHanyaAngka($string) {
        $pola = "/^\d+$/";
        return preg_match($pola, (string)$string);
    }

    /**
     * Memformat angka menjadi format mata uang dengan pemisah ribuan titik dan desimal koma.
     *
     * @param int|float|string $angka Nilai angka yang akan diformat.
     * @param string $mata_uang Simbol atau prefix mata uang (mis. 'Rp').
     * @param int $zero_padding Jumlah digit desimal.
     * @return string String hasil format mata uang.
     */
    function formatRupiah($angka, $mata_uang, $zero_padding) {
        $nilai = is_numeric($angka) ? (float)$angka : 0.0;
        $desimal = (int)$zero_padding;
        return $mata_uang . ' ' . number_format($nilai, $desimal, ',', '.');
    }

    /**
     * Mengambil nilai ('value') dari array data berdasarkan 'uid' tertentu.
     *
     * @param array $data Array data yang berisi elemen dengan kunci 'uid' dan 'value'.
     * @param mixed $uid UID yang dicari.
     * @return mixed Nilai yang sesuai atau null jika tidak ditemukan.
     */
    function getValueByUid($data, $uid) {
        if (!is_array($data)) {
            return null;
        }
        foreach ($data as $item) {
            if (isset($item['uid']) && $item['uid'] == $uid) {
                return $item['value'] ?? null;
            }
        }
        return null;
    }

    /**
     * Mencari apakah sebuah kata kunci ada di dalam array.
     *
     * @param array $data Array yang akan dicari.
     * @param mixed $keyword Nilai yang dicari.
     * @return bool True jika ditemukan, false jika tidak.
     */
    function SearchStringIntoArray($data, $keyword) {
        if (!is_array($data)) {
            return false;
        }
        foreach ($data as $item) {
            if ($item == $keyword) {
                return true;
            }
        }
        return false;
    }

    /**
     * Mengambil nilai kolom tertentu dari array asosiatif berdasarkan kecocokan kunci dan kata kunci.
     *
     * @param array $DatArray Array data multidimensi.
     * @param string $keyword_by Nama kunci yang dijadikan patokan pencarian.
     * @param mixed $keyword Nilai yang dicari pada $keyword_by.
     * @param string $value_parameter Nama kunci yang nilainya akan dikembalikan.
     * @return mixed Nilai yang ditemukan atau null jika tidak ditemukan.
     */
    function GetSometingByKeyword($DatArray, $keyword_by, $keyword, $value_parameter) {
        if (!is_array($DatArray)) {
            return null;
        }
        foreach ($DatArray as $item) {
            if (isset($item[$keyword_by]) && $item[$keyword_by] == $keyword) {
                return $item[$value_parameter] ?? null;
            }
        }
        return null;
    }

    /**
     * Memvalidasi format nomor rekening (hanya angka, maksimal 20 karakter).
     *
     * @param string $input Nomor rekening.
     * @return string "Valid" jika sesuai, atau pesan kesalahan.
     */
    function ValidasiRekening($input) {
        $input = (string)$input;
        if (!ctype_digit($input)) {
            return "Nomor Rekening harus berisi angka saja.";
        }
        if (strlen($input) > 20) {
            return "Nomor Rekening tidak boleh lebih dari 20 karakter.";
        }
        return "Valid";
    }

    /**
     * Memvalidasi format nama bank (hanya huruf dan spasi, maksimal 20 karakter).
     *
     * @param string $input Nama bank.
     * @return string "Valid" jika sesuai, atau pesan kesalahan.
     */
    function ValidasiBank($input) {
        $input = (string)$input;
        if (!preg_match('/^[a-zA-Z\s]*$/', $input)) {
            return "Nama Bank hanya boleh berisi huruf dan spasi.";
        }
        if (strlen($input) > 20) {
            return "Nama Bank tidak boleh lebih dari 20 karakter.";
        }
        return "Valid";
    }

    /**
     * Memvalidasi format nomor kontak (hanya angka, maksimal 20 karakter).
     *
     * @param string $input Nomor kontak.
     * @return string "Valid" jika sesuai, atau pesan kesalahan.
     */
    function ValidasiKontak($input) {
        $input = (string)$input;
        if (!preg_match('/^[0-9]*$/', $input)) {
            return "Kontak hanya boleh berisi huruf dan spasi.";
        }
        if (strlen($input) > 20) {
            return "Kontak tidak boleh lebih dari 20 karakter.";
        }
        return "Valid";
    }

    /**
     * Menyensor nomor rekening dengan mengganti karakter awal menjadi '*' dan menyisakan 4 digit terakhir.
     *
     * @param string $accountNumber Nomor rekening asli.
     * @return string Nomor rekening yang telah disensor.
     */
    function maskAccountNumber($accountNumber) {
        $accountNumber = (string)$accountNumber;
        $length = strlen($accountNumber);
        $lastFourDigits = substr($accountNumber, -4);
        $maskLength = max(0, $length - 4);
        $maskedPart = str_repeat('*', $maskLength);

        return $maskedPart . $lastFourDigits;
    }

    /**
     * Memvalidasi format token (hanya huruf dan angka, maksimal 20 karakter).
     *
     * @param string $input String token.
     * @return string "Valid" jika sesuai, atau pesan kesalahan.
     */
    function TokenValidation($input) {
        $input = (string)$input;
        if (!preg_match('/^[a-zA-Z0-9]*$/', $input)) {
            return "Input hanya boleh berisi huruf dan angka.";
        }
        if (strlen($input) > 20) {
            return "Input tidak boleh lebih dari 20 karakter.";
        }
        return "Valid";
    }

    /**
     * Membersihkan dan melakukan sanitasi dasar pada string input pengguna.
     *
     * @param mixed $input Input mentah dari pengguna.
     * @return string Input yang telah dibersihkan.
     */
    function validateAndSanitizeInput($input) {
        $input = (string)($input ?? '');
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input);
        $input = addslashes($input);
        return $input;
    }

    /**
     * Membuat kode captcha acak 6 karakter secara aman, menghapus captcha kedaluwarsa,
     * dan menyimpannya ke tabel log_captcha menggunakan prepared statement.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @return string Kode captcha asli jika berhasil disimpan, atau string kosong jika gagal.
     */
    function CreatCaptcha($Conn) {
        date_default_timezone_set("Asia/Jakarta");
        $now = date('Y-m-d H:i:s');

        $length = 6;
        $Captcha = "";
        $codeAlphabet = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789";
        $max = strlen($codeAlphabet);

        for ($i = 0; $i < $length; $i++) {
            $Captcha .= $codeAlphabet[random_int(0, $max - 1)];
        }

        $CodeMd5 = md5($Captcha);
        $expired = date('Y-m-d H:i:s', time() - 60);

        // Hapus captcha yang sudah kedaluwarsa menggunakan prepared statement
        $stmtDelete = $Conn->prepare("DELETE FROM log_captcha WHERE datetime_creat < ?");
        if ($stmtDelete !== false) {
            $stmtDelete->bind_param("s", $expired);
            $stmtDelete->execute();
            $stmtDelete->close();
        }

        // Simpan captcha baru ke database menggunakan prepared statement
        $stmtInsert = $Conn->prepare("INSERT INTO log_captcha (datetime_creat, captcha) VALUES (?, ?)");
        if ($stmtInsert === false) {
            return "";
        }

        $stmtInsert->bind_param("ss", $now, $CodeMd5);
        $InputCaptcha = $stmtInsert->execute();
        $stmtInsert->close();

        if ($InputCaptcha) {
            return $Captcha;
        }
        return "";
    }

    /**
     * Menghitung usia berdasarkan tanggal lahir terhadap tanggal hari ini.
     *
     * @param string $tanggal_lahir Tanggal lahir (format valid DateTime).
     * @return string Usia dalam satuan tahun, bulan, atau hari.
     */
    function hitung_usia($tanggal_lahir) {
        $birthDate = new DateTime($tanggal_lahir);
        $today = new DateTime("today");
        if ($birthDate > $today) {
            exit("Usia tidak valid");
        }

        $diff = $today->diff($birthDate);
        $y = $diff->y;
        $m = $diff->m;
        $d = $diff->d;

        if ($y > 0) {
            return $y . " tahun";
        } elseif ($m > 0) {
            return $m . " bulan";
        }
        return $d . " hari";
    }

    /**
     * Memvalidasi format tanggal sesuai format yang ditentukan.
     *
     * @param string $date String tanggal.
     * @param string $format Format tanggal yang diharapkan (default 'Y-m-d').
     * @return bool True jika format dan tanggal valid, false jika tidak.
     */
    function ValidasiTanggal($date, $format = 'Y-m-d') {
        $d = DateTime::createFromFormat($format, (string)$date);
        return $d && $d->format($format) === $date;
    }

    /**
     * Mengirimkan HTTP GET request menggunakan cURL dan mengembalikan responsnya.
     *
     * @param string $url URL tujuan.
     * @return string|false Respons dari server atau false jika gagal.
     */
    function CurlGet($url) {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => '' . $url . '',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => 0,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CUSTOMREQUEST => 'GET'
        ));
        $GetResponse = curl_exec($curl);

        return $GetResponse;
    }

    /**
     * Menghitung waktu kedaluwarsa dengan menambahkan sejumlah milidetik ke waktu awal.
     *
     * @param string $dateTime Waktu awal (format DateTime).
     * @param int|float $milliseconds Jumlah milidetik yang ditambahkan.
     * @return string Waktu hasil dalam format 'Y-m-d H:i:s'.
     */
    function calculateExpirationTimeFromDateTime($dateTime, $milliseconds) {
        $date = new DateTime($dateTime);
        $ms = (int)$milliseconds;

        $seconds = intdiv($ms, 1000);
        $microseconds = ($ms % 1000) * 1000;

        if ($seconds >= 0) {
            $date->add(new DateInterval("PT{$seconds}S"));
        } else {
            $absSeconds = abs($seconds);
            $date->sub(new DateInterval("PT{$absSeconds}S"));
        }

        if ($microseconds !== 0) {
            $sign = $microseconds > 0 ? '+' : '';
            $date->modify("{$sign}{$microseconds} microseconds");
        }

        return $date->format('Y-m-d H:i:s');
    }

    /**
     * Menyimpan log pemanggilan API ke tabel log_api menggunakan prepared statement.
     *
     * @param mysqli $Conn Koneksi database MySQLi.
     * @param mixed $id_setting_api_key ID setting API key.
     * @param string $title_api_key Nama/judul API key.
     * @param string $service_name Nama layanan API.
     * @param int|string $response_code Kode respons.
     * @param string $response_text Teks respons.
     * @param string $datetime Waktu log.
     * @return string "Success" jika berhasil, atau pesan error.
     */
    function insertLogApi($Conn, $id_setting_api_key, $title_api_key, $service_name, $response_code, $response_text, $datetime) {
        $stmt = $Conn->prepare("INSERT INTO log_api (
            id_setting_api_key,
            title_api_key,
            service_name,
            response_code,
            response_text,
            datetime_log
        ) VALUES (?, ?, ?, ?, ?, ?)");

        if ($stmt === false) {
            return "Error preparing statement: " . htmlspecialchars($Conn->error);
        }

        $stmt->bind_param("ssssss", $id_setting_api_key, $title_api_key, $service_name, $response_code, $response_text, $datetime);

        if ($stmt->execute()) {
            $response = "Success";
        } else {
            $response = "Error Insert Data: " . htmlspecialchars($stmt->error);
        }

        $stmt->close();

        return $response;
    }

    /**
     * Menghasilkan string ID acak 36 karakter secara aman (CSPRNG).
     *
     * @return string String acak 36 karakter.
     */
    function generateUuidV1() {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $maxIndex = strlen($chars) - 1;
        $length = 36;
        $uuid = '';
        for ($i = 0; $i < $length; $i++) {
            $uuid .= $chars[random_int(0, $maxIndex)];
        }
        return $uuid;
    }

    /**
     * Mengonversi angka bulan ('01'-'12') menjadi nama bulan dalam bahasa Indonesia.
     *
     * @param string $angkaBulan Dua digit angka bulan.
     * @return string Nama bulan atau 'Bulan tidak valid'.
     */
    function getNamaBulan($angkaBulan) {
        $namaBulan = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];

        return $namaBulan[$angkaBulan] ?? 'Bulan tidak valid';
    }

    /**
     * Memvalidasi gambar base64 berdasarkan format encoding, ukuran maksimum, dan tipe MIME (JPEG/PNG).
     *
     * @param string $base64_string String gambar dalam format base64.
     * @param int $max_size Ukuran maksimum dalam byte.
     * @return string Data biner gambar jika valid, atau pesan kesalahan.
     */
    function validate_base64_image($base64_string, $max_size) {
        $decoded_image = base64_decode((string)$base64_string, true);
        if ($decoded_image === false) {
            return "Format base64 tidak valid.";
        }

        if (strlen($decoded_image) > (int)$max_size) {
            return "Ukuran file gambar melebihi batas maksimum.";
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $finfo->buffer($decoded_image);

        if ($mime_type !== 'image/jpeg' && $mime_type !== 'image/png') {
            return "Tipe MIME tidak valid. Hanya JPEG dan PNG diperbolehkan.";
        }

        return $decoded_image;
    }

    /**
     * Mengubah ukuran gambar (JPEG/PNG/GIF) ke dimensi baru dan mengembalikannya dalam format base64 JPEG.
     *
     * @param string $file Path file gambar sumber.
     * @param int $new_width Lebar gambar baru (pixel).
     * @param int $new_height Tinggi gambar baru (pixel).
     * @return string Gambar hasil resize dalam encoding base64.
     */
    function resizeImage($file, $new_width, $new_height) {
        $image_info = getimagesize($file);
        $mime_type = $image_info['mime'];

        if ($mime_type == 'image/jpeg') {
            $source_image = imagecreatefromjpeg($file);
        } elseif ($mime_type == 'image/png') {
            $source_image = imagecreatefrompng($file);
        } elseif ($mime_type == 'image/gif') {
            $source_image = imagecreatefromgif($file);
        } else {
            die("Format gambar tidak didukung");
        }

        $new_width = (int)$new_width;
        $new_height = (int)$new_height;
        $original_width = imagesx($source_image);
        $original_height = imagesy($source_image);

        $resized_image = imagecreatetruecolor($new_width, $new_height);
        imagecopyresampled($resized_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height);

        ob_start();
        imagejpeg($resized_image);
        $image_data = ob_get_contents();
        ob_end_clean();

        return base64_encode($image_data);
    }

    /**
     * Menyensor alamat email dengan menampilkan 2 karakter awal username diikuti '**' dan domainnya.
     *
     * @param string $email Alamat email asli.
     * @return string Alamat email yang telah disensor.
     */
    function SensorEmail($email) {
        $email = (string)$email;
        if (strpos($email, '@') === false) {
            return $email;
        }
        list($username, $domain) = explode("@", $email, 2);
        $masked_username = substr($username, 0, 2) . '**';
        return $masked_username . '@' . $domain;
    }

    /**
     * Menyensor nomor kontak dengan mengganti 3 digit terakhir menjadi '***'.
     *
     * @param string $kontak Nomor kontak asli.
     * @return string Nomor kontak yang telah disensor.
     */
    function SensorKontak($kontak) {
        $kontak = (string)$kontak;
        $length = strlen($kontak);
        $visibleLength = max(0, $length - 3);
        return substr($kontak, 0, $visibleLength) . '***';
    }

    /**
     * Mengonversi nilai ukuran dari satuan tertentu (cm, in, px, mm) ke milimeter (mm).
     *
     * @param int|float|string $value Nilai ukuran.
     * @param string $unit Satuan asal ('cm', 'in', 'px', 'mm').
     * @return float Nilai dalam milimeter.
     */
    function convertToMm($value, $unit) {
        $num = is_numeric($value) ? (float)$value : 0.0;
        switch (strtolower((string)$unit)) {
            case 'cm':
                return $num * 10.0;
            case 'in':
                return $num * 25.4;
            case 'px':
                return ($num * 25.4) / 96.0;
            default:
                return $num;
        }
    }

    /**
     * Mengonversi nilai ukuran dari satuan tertentu (cm, in, mm, px) ke piksel (px) dengan asumsi 96 DPI.
     *
     * @param int|float|string $value Nilai ukuran.
     * @param string $unit Satuan asal ('cm', 'in', 'mm', 'px').
     * @return float Nilai dalam piksel.
     */
    function convertToPx($value, $unit) {
        $num = is_numeric($value) ? (float)$value : 0.0;
        switch (strtolower((string)$unit)) {
            case 'cm':
                return $num * 37.7952755906;
            case 'in':
                return $num * 96.0;
            case 'mm':
                return $num * 3.77952755906;
            default:
                return $num;
        }
    }

    /**
     * Mengecek status transaksi berdasarkan order_id melalui endpoint API pembayaran menggunakan cURL POST.
     *
     * @param string $url Base URL layanan pembayaran.
     * @param string $api_key API key otentikasi.
     * @param string $order_id ID pesanan yang diperiksa.
     * @return string Respons JSON terformat berisi status dan metadata transaksi.
     */
    function transaction_status_by_order_id($url, $api_key, $order_id) {
        $code = 201;
        $message = "No Service";
        $metadata = [];
        $headers = array('Content-Type: application/json');
        $arr = array(
            "api_key" => $api_key,
            "order_id" => $order_id
        );
        $json = json_encode($arr);

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, "$url/transaction_status.php");
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($curl, CURLOPT_POSTFIELDS, $json);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);

        $response_curl = curl_exec($curl);

        if ($response_curl === false) {
            $message = 'CURL Error: ' . curl_error($curl);
            $code = 201;
            $metadata = [];
        } else {
            $decoded = json_decode($response_curl, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $message = 'Invalid JSON response: ' . json_last_error_msg();
                $code = 201;
                $metadata = [];
            } else {
                $code = 200;
                $message = "Response Accept";
                $metadata = $decoded['response'] ?? [];
            }
        }

        $Array = [
            "response" => [
                "code" => $code,
                "message" => $message
            ],
            "metadata" => $metadata ?? []
        ];
        return json_encode($Array, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
?>
