<?php
    require '../../vendor/autoload.php';
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";

    date_default_timezone_set("Asia/Jakarta");

    // Validasi Session
    if(empty($SessionIdAkses)){
        echo 'Sesi akses sudah berakhir, silahkan login ulang!';
        exit;
    }

    // Tangkap id_event
    if(empty($_GET['id_event'])){
        echo 'ID Event Tidak Boleh Kosong!';
        exit;
    }

    // Tangkap id_event_kategori
    if(empty($_GET['id_event_kategori'])){
        echo 'ID Kategori Event Tidak Boleh Kosong!';
        exit;
    }

    // Variabel id_event dan sanitasi
    $id_event = validateAndSanitizeInput($_GET['id_event']);
    $id_event_kategori = validateAndSanitizeInput($_GET['id_event_kategori']);

    // Ambil Nama Event
    $nama_event = GetDetailData($Conn,'event','id_event',$id_event,'nama_event');
    $kategori   = GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'kategori');

    // Ambil daftar peserta
    $query_peserta = mysqli_query($Conn, "SELECT * FROM event_peserta WHERE id_event='$id_event' AND id_event_kategori='$id_event_kategori'");
    if(mysqli_num_rows($query_peserta) == 0){
        echo 'Tidak Ada Data Peserta Pada Event '.$nama_event;
        exit;
    }

    // Ambil daftar assessment form
    $query_assesment = mysqli_query($Conn, "SELECT id_event_assesment_form, form_name FROM event_assesment_form WHERE id_event='$id_event'");
    $assesment_forms = [];
    while($row = mysqli_fetch_assoc($query_assesment)){
        $assesment_forms[] = $row;
    }

    // Buat Spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Judul
    $sheet->setCellValue('A1', $nama_event);
    $sheet->mergeCells('A1:H1');

    // Header Utama
    $col = 1;
    $sheet->setCellValueByColumnAndRow($col++, 2, "No");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Tgl/Jam");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Member");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Nama Peserta");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Email");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Event");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Kategori");
    $sheet->setCellValueByColumnAndRow($col++, 2, "BIB");

    // Tambahkan kolom assessment secara dinamis
    foreach($assesment_forms as $form){
        $sheet->setCellValueByColumnAndRow($col++, 2, $form['form_name']);
    }

    $sheet->setCellValueByColumnAndRow($col++, 2, "Biaya");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Status");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Tgl.Bayar");
    $sheet->setCellValueByColumnAndRow($col++, 2, "Checkin");

    // Isi Data
    $rowNum = 3;
    $no = 1;
    $query_peserta = mysqli_query($Conn, "SELECT * FROM event_peserta WHERE id_event='$id_event' AND id_event_kategori='$id_event_kategori'");
    while($data_peserta = mysqli_fetch_assoc($query_peserta)){
        $col = 1;
        $id_event_peserta   = $data_peserta['id_event_peserta'];
        $id_event_kategori  = $data_peserta['id_event_kategori'];
        $id_member          = $data_peserta['id_member'];
        $nama               = $data_peserta['nama'];
        $email              = $data_peserta['email'];
        $biaya_pendaftaran  = $data_peserta['biaya_pendaftaran'];
        $datetime           = date('d/m/Y H:i',strtotime($data_peserta['datetime']));
        $status             = $data_peserta['status'];
        $tgl_bayar="-";
        if($status=="Lunas"){
            if(!empty($data_peserta['kode_transaksi'])){
                $kode_transaksi   = $data_peserta['kode_transaksi'];
                $tgl_bayar=GetDetailData($Conn,'transaksi_payment ','kode_transaksi',$kode_transaksi,'datetime');
            }
        }
        
        $nama_member = GetDetailData($Conn,'member','id_member',$id_member,'nama');
        $nama_kategori = GetDetailData($Conn,'event_kategori','id_event_kategori',$id_event_kategori,'kategori');

        //Buka BIB
        $bib = GetDetailData($Conn,'event_bib','id_event_peserta',$id_event_peserta,'bib');
        if(empty($bib)){
            $bib="-";
        }
        
        //Datetime Checkin
        $datetime_scan = GetDetailData($Conn,'event_checkin','id_event_peserta',$id_event_peserta,'datetime_scan');
        if(empty($datetime_scan)){
            $datetime_scan_format   = "-";
        }else{
            $datetime_scan_format   = date('d/m/Y H:i', strtotime($datetime_scan));
        }
        
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $no++);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $datetime);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $nama_member);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $nama);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $email);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $nama_event);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $nama_kategori);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $bib);
        
        // Isi kolom assessment
        foreach($assesment_forms as $form){
            $id_event_assesment_form = $form['id_event_assesment_form'];
            $Qry = $Conn->prepare("SELECT assesment_value FROM event_assesment WHERE id_event_peserta = ? AND id_event_assesment_form = ?");
            $Qry->bind_param("ss", $id_event_peserta, $id_event_assesment_form);
            $Qry->execute();
            $Result = $Qry->get_result();
            $Data = $Result->fetch_assoc();
            $assesment_value = $Data['assesment_value'] ?? '';
            $sheet->setCellValueByColumnAndRow($col++, $rowNum, $assesment_value);
            $Qry->close();
        }
        
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $biaya_pendaftaran);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $status);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $tgl_bayar);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $datetime_scan_format);
        
        $rowNum++;
    }

    // Auto Size Kolom
    foreach(range('A',$sheet->getHighestColumn()) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Nama file (sanitize nama event)
    $nama_file_event = preg_replace('/[^A-Za-z0-9_\-]/', '_', $nama_event);
    $tanggal_export = date('Ymd_His');
    $filename = $nama_file_event."_".$tanggal_export.".xlsx";

    // Output ke browser
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment;filename=\"$filename\"");
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
?>
