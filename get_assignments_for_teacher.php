<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Adjust this to your frontend domain in production

$response = ['success' => false, 'data' => [], 'message' => ''];

// --- AUTHENTICATION CHECK ---
// For demo, we check a custom header. In real app, use sessions or JWT.
if (!isset($_SERVER['HTTP_X_AUTH_TOKEN']) || $_SERVER['HTTP_X_AUTH_TOKEN'] !== 'true') {
    // If not authenticated, send 401 Unauthorized status
    http_response_code(401);
    $response['message'] = 'Tidak Terautentikasi. Mohon login kembali.';
    echo json_encode($response);
    exit();
}
// --- END AUTHENTICATION CHECK ---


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

// Get filter parameters from GET request
$filterKodeGuru = $_GET['kodeGuru'] ?? '';
$filterSubmissionDate = $_GET['submissionDate'] ?? ''; 

// Trim whitespace from filter values
$filterKodeGuru = trim($filterKodeGuru);
$filterSubmissionDate = trim($filterSubmissionDate);

// Base SQL query
$sql = "SELECT nis, nama, kelas, kode_guru, nama_tugas, jenis_tugas, file_path, submission_time FROM tugas_dikirim WHERE 1=1";
$params = [];
$types = "";

// Add filters if provided
if (!empty($filterKodeGuru)) {
    $sql .= " AND kode_guru = ?";
    $params[] = $filterKodeGuru;
    $types .= "s";
}
if (!empty($filterSubmissionDate)) { 
    $sql .= " AND DATE(submission_time) = ?";
    $params[] = $filterSubmissionDate;
    $types .= "s";
}

$sql .= " ORDER BY submission_time DESC"; // Order by latest submissions

// Prepare the SQL statement
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    // Log and return error if statement preparation fails
    error_log("SQL Prepare Error: " . $conn->error . " Query: " . $sql);
    $response['message'] = 'Gagal menyiapkan statement SQL: ' . $conn->error;
    echo json_encode($response);
    exit();
}

// Bind parameters if any
if (!empty($params)) {
    if (call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $params)) === false) {
        error_log("Parameter Bind Error: " . $stmt->error . " Query: " . $sql . " Params: " . print_r($params, true));
        $response['message'] = 'Gagal mengikat parameter: ' . $stmt->error;
        echo json_encode($response);
        exit();
    }
}

// Execute the statement
if ($stmt->execute()) {
    $result = $stmt->get_result();
    $assignments = [];
    while ($row = $result->fetch_assoc()) {
        $assignments[] = $row;
    }
    $response['success'] = true;
    $response['data'] = $assignments;
} else {
    error_log("SQL Execute Error: " . $stmt->error . " Query: " . $sql . " Params: " . print_r($params, true));
    $response['message'] = 'Gagal mengambil data tugas: ' . $stmt->error;
}

$stmt->close();
$conn->close();
echo json_encode($response);
?>
