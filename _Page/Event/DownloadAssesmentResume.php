<?php
    date_default_timezone_set('Asia/Jakarta');
    include "../../_Config/Connection.php";
    include "../../_Config/GlobalFunction.php";
    include "../../_Config/Session.php";
    include "../../_Config/SettingGeneral.php";
    
    // Load PHPSpreadsheet classes
    require '../../vendor/autoload.php';
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Cell\DataType;

    $ShortBy = "DESC";
    $OrderBy = "datetime";
    
    // Validasi Kelengkapan Data
    if (empty($SessionIdAkses)) {
        echo 'Sesi Akses Sudah Berakhir! Silahkan Login Ulang!';
        exit();
    } 
    
    if (empty($_GET['id'])) {
        echo 'ID Event Tidak Boleh Kosong!';
        exit();
    } 
    
    $id_event = validateAndSanitizeInput($_GET['id']);
    // Validasi apakah data event ada di database
    $id_event_validasi = GetDetailData($Conn, 'event', 'id_event', $id_event, 'id_event');
    if (empty($id_event_validasi)) {
        echo 'ID Event Tidak Valid Atau Tidak Ditemukan Pada Database!';
        exit();
    }

    // Create new Spreadsheet object
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Set document properties
    $spreadsheet->getProperties()
        ->setCreator("Your System")
        ->setTitle("Assessment Resume")
        ->setSubject("Event Assessment Data");

    // Add headers
    $sheet->setCellValueExplicit('A1', 'No', DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('B1', 'Nama', DataType::TYPE_STRING);
    
    // Get assessment forms and create headers
    $query = mysqli_query($Conn, "SELECT form_name FROM event_assesment_form WHERE id_event='$id_event' ORDER BY form_name ASC");
    $column = 'C'; // Start from column C
    $form_headers = [];
    while ($data = mysqli_fetch_assoc($query)) {
        $form_name = $data['form_name'];
        $sheet->setCellValueExplicit($column.'1', $form_name, DataType::TYPE_STRING);
        $form_headers[$column] = $form_name; // Store with column letter as key
        $column++;
    }

    // Style for header row
    $headerStyle = [
        'font' => ['bold' => true],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
    ];
    $sheet->getStyle('A1:'.$column.'1')->applyFromArray($headerStyle);

    // Add data rows
    $row = 2;
    $query = mysqli_query($Conn, "SELECT * FROM event_peserta WHERE id_event='$id_event' ORDER BY $OrderBy $ShortBy");
    while ($data = mysqli_fetch_assoc($query)) {
        $id_event_peserta = $data['id_event_peserta'];
        $nama = $data['nama'];
        
        // Explicitly set data types to avoid warnings
        $sheet->setCellValueExplicit('A'.$row, $row-1, DataType::TYPE_NUMERIC);
        $sheet->setCellValueExplicit('B'.$row, $nama, DataType::TYPE_STRING);
        
        // Get assessment values for each form
        foreach ($form_headers as $col => $form_name) {
            // Get the id_event_assesment_form for this form_name
            $form_query = mysqli_query($Conn, "SELECT id_event_assesment_form FROM event_assesment_form WHERE id_event='$id_event' AND form_name='$form_name' LIMIT 1");
            $form_data = mysqli_fetch_assoc($form_query);
            $id_event_assesment_form = $form_data['id_event_assesment_form'];
            
            // Get assessment value
            $Qry = $Conn->prepare("SELECT id_event_assesment, assesment_value, status_assesment FROM event_assesment WHERE id_event_assesment_form = ? AND id_event_peserta = ?");
            $Qry->bind_param("ss", $id_event_assesment_form, $id_event_peserta);
            $Qry->execute();
            $Result = $Qry->get_result();
            $Data = $Result->fetch_assoc();
            $Qry->close();
            
            $ValueForm = (empty($Data['id_event_assesment'])) ? 'None (Tidak Ada)' : $Data['assesment_value'];
            
            // Determine the data type
            $dataType = is_numeric($ValueForm) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
            $sheet->setCellValueExplicit($col.$row, $ValueForm, $dataType);
        }
        
        $row++;
    }

    // Auto-size columns
    foreach (range('A', $column) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Set the file name
    $filename = 'assesment_resume_' . date('YmdHis') . '.xlsx';

    // Redirect output to a client's web browser (Xlsx)
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
?>