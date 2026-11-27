<?php
header('Content-Type: application/json');
include "../../_Config/Connection.php";
include "../../_Config/GlobalFunction.php";
include "../../_Config/SettingGeneral.php";
include "../../_Config/SettingEmail.php";

// Validasi
if (empty($_POST['id_event_kategori'])) {
    echo json_encode([
        'status' => 'failed',
        'message' => 'ID kategori event tidak ditemukan'
    ]);
    exit;
}

$id_event_kategori = $_POST['id_event_kategori'];

$kategori = GetDetailData($Conn, 'event_kategori', 'id_event_kategori', $id_event_kategori, 'kategori');
$id_event = GetDetailData($Conn, 'event_kategori', 'id_event_kategori', $id_event_kategori, 'id_event');
$nama_event = GetDetailData($Conn, 'event', 'id_event', $id_event, 'nama_event');

// Ambil semua peserta di kategori tersebut
$query_peserta = mysqli_query($Conn, "SELECT id_event_peserta, email FROM event_peserta WHERE id_event_kategori='$id_event_kategori'");

if (mysqli_num_rows($query_peserta) === 0) {
    echo json_encode([
        'status' => 'failed',
        'message' => 'Tidak ada peserta untuk kategori ini'
    ]);
    exit;
}

$total = 0;
while ($row = mysqli_fetch_assoc($query_peserta)) {
    $id_event_peserta = $row['id_event_peserta'];
    $email = trim($row['email']);

    // Abaikan jika email kosong
    if (empty($email)) continue;

    // Ambil data BIB
    $get_bib = mysqli_query($Conn, "SELECT id_event_bib FROM event_bib WHERE id_event_peserta='$id_event_peserta'");
    if (mysqli_num_rows($get_bib) > 0) {

        //Buat variabel bib
        $bib = GetDetailData($Conn,'event_bib','id_event_peserta',$id_event_peserta,'bib');
        $send_email = GetDetailData($Conn,'event_bib','id_event_peserta',$id_event_peserta,'send_email');
        $nama = GetDetailData($Conn,'event_peserta','id_event_peserta',$id_event_peserta,'nama');
        $tautan_qr = "$base_url/qr_code.php?id=$id_event_peserta&bib=$bib";

        if($send_email!==1){
            //Apabila Proses Berhasil, Kirim Email
            $pesan='
                Kepada Yth '.$nama.'<br>
                Berikut ini adalah tautan menuju kode QR untuk proses Check in pda event <b>'.$nama_event.'</b><br>
                <a href="'.$tautan_qr.'">Buka Tautan Berikut</a><br>
                Jika tautan tidak tampil, silahkan gunakan tautan manual berikut :<br> 
                '.$tautan_qr.'<br>
            ';
            $ch = curl_init();
            $headers = array(
                'Content-Type: Application/JSON',          
                'Accept: Application/JSON'     
            );
            $arr = array(
                "subjek" => "Download QR Code - $nama_event",
                "email_asal" => "$email_gateway",
                "password_email_asal" => "$password_gateway",
                "url_provider" => "$url_provider",
                "nama_pengirim" => "$nama_pengirim",
                "email_tujuan" => "$email",
                "nama_tujuan" => "$nama",
                "pesan" => "$pesan",
                "port" => "$port_gateway"
            );
            $json = json_encode($arr);
            curl_setopt($ch, CURLOPT_URL, "$url_service");
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, 1000); 
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $content = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            $get =json_decode($content, true);
            // Jika sudah ada, update send_email=1
            mysqli_query($Conn, "UPDATE event_bib SET send_email=1 WHERE id_event_peserta='$id_event_peserta'");
        }
    }else{
        // Jika belum ada, tetap update send_email=1
        mysqli_query($Conn, "UPDATE event_bib SET send_email=1 WHERE id_event_peserta='$id_event_peserta'");
    }
    $total++;
}

// Kirim respon
echo json_encode([
    'status' => 'success',
    'message' => 'Simulasi pengiriman email selesai.',
    'total' => $total
]);
?>
