<?php
include '../_Config/Connection.php';
include '../_Config/GlobalFunction.php';
date_default_timezone_set('Asia/Jakarta');
$now = date('Y-m-d H:i:s');
$stmt = $Conn->prepare('SELECT xtoken FROM api_session WHERE datetime_expired > ? LIMIT 1');
$stmt->bind_param('s', $now);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
if ($res) {
    echo $res['xtoken'];
} else {
    echo "No valid token found";
}
?>
