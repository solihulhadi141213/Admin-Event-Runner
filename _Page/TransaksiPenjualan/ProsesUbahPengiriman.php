<?php
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingEmail.php";

    date_default_timezone_set("Asia/Jakarta");
    $now = date('Y-m-d H:i:s');

    $response = ['success' => false, 'message' => ''];
    $errors = [];

    if (empty($SessionIdAkses)) {
        $errors[]='Sesi akses sudah berakhir, silahkan login ulang!.';
    }

    if (empty($_POST['kode_transaksi'])) {
        $errors[]="Kode Transaksi tidak boleh kosong!";
    }

    if (empty($_POST['status_pengiriman'])) {
        $errors[]="Status Pengiriman tidak boleh kosong!";
    }

    if (empty($_POST['metode'])) {
        $errors[]="Metode Pengiriman tidak boleh kosong!";
    }

    if(!empty($errors)){
        $response['message']=implode('<br>',$errors);
        echo json_encode($response);
        exit;
    }

    $kode_transaksi=$_POST['kode_transaksi'];
    $status_pengiriman=$_POST['status_pengiriman'];
    $metode_pengiriman=$_POST['metode'];

    $no_resi = $_POST['no_resi'] ?? "";
    $kurir = $_POST['kurir'] ?? "";
    $tanggal_pengiriman = $_POST['tanggal_pengiriman'] ?? date('Y-m-d');
    $jam_pengiriman = $_POST['jam_pengiriman'] ?? date('H:i:s');
    $datetime_pengiriman="$tanggal_pengiriman $jam_pengiriman";
    $ongkir = $_POST['ongkir'] ?? 0;
    $link_pengiriman = $_POST['link_pengiriman'] ?? "";

    /* ASAL */
    $asal_pengiriman=[
        "nama"=>$_POST['asal_pengiriman_nama'] ?? "",
        "provinsi"=>$_POST['asal_pengiriman_provinsi'] ?? "",
        "kabupaten"=>$_POST['asal_pengiriman_kabupaten'] ?? "",
        "kecamatan"=>$_POST['asal_pengiriman_kecamatan'] ?? "",
        "desa"=>$_POST['asal_pengiriman_desa'] ?? "",
        "rt_rw"=>$_POST['asal_pengiriman_rt_rw'] ?? "",
        "kode_pos"=>$_POST['asal_pengiriman_kode_pos'] ?? "",
        "kontak"=>$_POST['asal_pengiriman_kontak'] ?? "",
    ];
    $asal_pengiriman=json_encode($asal_pengiriman);

    /* TUJUAN */
    $tujuan_pengiriman=[
        "metode_pengiriman"=>$metode_pengiriman,
        "alamat_pengiriman"=>$_POST['alamt_pengiriman'] ?? "",
        "kurir"=>$kurir,
        "cost_ongkir_item"=>$ongkir."|".$kurir,
        "rt_rw"=>$_POST['tujuan_pengiriman_rt_rw'] ?? "",
        "nama"=>$_POST['tujuan_pengiriman_nama'] ?? "",
        "kontak"=>$_POST['tujuan_pengiriman_kontak'] ?? "",
    ];
    $tujuan_pengiriman=json_encode($tujuan_pengiriman);

    /* DATA TRANSAKSI */
    $tagihan          = (int)GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'tagihan');
    $ppn_pph          = (int)GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'ppn_pph');
    $biaya_layanan    = (int)GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'biaya_layanan');
    $biaya_lainnya    = GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'biaya_lainnya');
    $potongan_lainnya = GetDetailData($Conn,'transaksi','kode_transaksi',$kode_transaksi,'potongan_lainnya');

    /* HITUNG BIAYA LAIN */
    $jumlah_biaya_lainnya=0;
    $biaya_lainnya_arry=json_decode($biaya_lainnya,true);
    if(is_array($biaya_lainnya_arry)){
        foreach($biaya_lainnya_arry as $row){
            $jumlah_biaya_lainnya+=(int)$row['nominal_biaya'];
        }
    }

    /* HITUNG POTONGAN */
    $jumlah_potongan_lainnya=0;
    $potongan_lainnya_arry=json_decode($potongan_lainnya,true);
    if(is_array($potongan_lainnya_arry)){
        foreach($potongan_lainnya_arry as $row){
            $jumlah_potongan_lainnya+=(int)$row['nominal_potongan'];
        }
    }

    $jumlah=($tagihan+$ongkir+$ppn_pph+$biaya_layanan+$jumlah_biaya_lainnya)-$jumlah_potongan_lainnya;

    /* UPDATE PENGIRIMAN */
    $stmt=$Conn->prepare("UPDATE transaksi_pengiriman SET 
    no_resi=?,
    kurir=?,
    asal_pengiriman=?,
    tujuan_pengiriman=?,
    status_pengiriman=?,
    datetime_pengiriman=?,
    ongkir=?,
    link_pengiriman=?
    WHERE kode_transaksi=?");

    $stmt->bind_param("ssssssiss",
    $no_resi,
    $kurir,
    $asal_pengiriman,
    $tujuan_pengiriman,
    $status_pengiriman,
    $datetime_pengiriman,
    $ongkir,
    $link_pengiriman,
    $kode_transaksi
    );

    if(!$stmt->execute()){
        $response['message']="Gagal update pengiriman";
        echo json_encode($response);
        exit;
    }

    /* UPDATE TRANSAKSI */
    $stmt2=$Conn->prepare("UPDATE transaksi SET
    ongkir=?,
    jumlah=?,
    pengiriman=?
    WHERE kode_transaksi=?");

    $stmt2->bind_param("iiss",
    $ongkir,
    $jumlah,
    $metode_pengiriman,
    $kode_transaksi
    );

    if(!$stmt2->execute()){
        $response['message']="Gagal update transaksi";
        echo json_encode($response);
        exit;
    }

    /* LOG */
    $kategori_log="Transaksi Penjualan";
    $deskripsi_log="Edit Pengiriman";
    addLog($Conn,$SessionIdAkses,$now,$kategori_log,$deskripsi_log);

    $response['success']=true;
    $response['message']="Edit Pengiriman Berhasil";

    echo json_encode($response);
?>
