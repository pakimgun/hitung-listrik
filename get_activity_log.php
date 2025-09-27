<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set default timezone to Asia/Jakarta (WIB)
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Adjust this to your frontend domain in production

$response = ['success' => false, 'data' => [], 'message' => ''];

// Database Configuration
$servername = "localhost";
$username = "sql_tugas_tkjsma"; // Replace with your database username
$password = "0053cf9e281358";     // Replace with your database password
$dbname = "sql_tugas_tkjsma";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    $response['message'] = "Koneksi database gagal: " . $conn->connect_error;
    echo json_encode($response);
    exit();
}

// Fetch latest 10 assignments ordered by submission_time
$sql = "SELECT nis, nama, kelas, kode_guru, nama_tugas, jenis_tugas, file_path, submission_time FROM tugas_dikirim ORDER BY submission_time DESC LIMIT 10";
$result = $conn->query($sql);

if ($result) {
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    $response['success'] = true;
    $response['data'] = $logs;
} else {
    $response['message'] = 'Gagal mengambil log aktivitas: ' . $conn->error;
}

$conn->close();
echo json_encode($response);
?>
