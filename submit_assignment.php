<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set default timezone to Asia/Jakarta (WIB)
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Adjust this to your frontend domain in production

$response = ['success' => false, 'message' => ''];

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
    // Stop execution if connection fails
    exit();
}

// Ensure the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from the form
    $nis = $_POST['nis'] ?? '';
    $nama = $_POST['nama'] ?? '';
    $kelas = $_POST['kelas'] ?? '';
    $kodeGuru = $_POST['kodeGuru'] ?? '';
    $namaTugas = $_POST['namaTugas'] ?? '';
    $jenisTugas = $_POST['jenisTugas'] ?? '';

    // Basic input validation
    if (empty($nis) || empty($nama) || empty($kelas) || empty($kodeGuru) || empty($namaTugas) || empty($jenisTugas)) {
        $response['message'] = 'Semua kolom wajib diisi. Pastikan semua data formulir terkirim.';
        echo json_encode($response);
        exit();
    }

    // Directory where files will be stored
    $uploadDir = 'tugas/';
    if (!is_dir($uploadDir)) {
        // Try to create the directory if it doesn't exist
        if (!mkdir($uploadDir, 0777, true)) {
            $response['message'] = 'Gagal membuat direktori unggahan: ' . $uploadDir . '. Periksa izin server.';
            echo json_encode($response);
            exit();
        }
    }

    $file_path = ''; // This will store the single URL or comma-separated file paths

    // Logic based on assignment type
    if ($jenisTugas === 'URL') {
        // If assignment type is URL, get the URL value from the input
        $file_path = $_POST['uploadTugas'] ?? ''; // 'uploadTugas' is the input name for URL as well
        if (empty($file_path)) {
            $response['message'] = 'URL tugas tidak boleh kosong.';
            echo json_encode($response);
            exit();
        }
    } else { // If assignment type is FILE or FOTO
        // Check if files were uploaded and if it's an array (for multiple files)
        if (isset($_FILES['uploadTugas']) && is_array($_FILES['uploadTugas']['name'])) {
            $uploaded_files_paths = [];
            $total_files_uploaded = 0;

            // Loop through each uploaded file
            foreach ($_FILES['uploadTugas']['name'] as $key => $name) {
                // Check if there's an actual file uploaded for this index and no error
                if ($_FILES['uploadTugas']['error'][$key] === UPLOAD_ERR_OK) {
                    $fileTmpPath = $_FILES['uploadTugas']['tmp_name'][$key];
                    $originalFileName = basename($name);
                    
                    // Get file extension
                    $fileExtension = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));

                    // Clean and format name for the file
                    // Remove unsafe characters for filenames and replace spaces with underscores
                    $cleanNis = preg_replace('/[^a-zA-Z0-9]/', '', $nis);
                    $cleanNama = preg_replace('/[^a-zA-Z0-9_ -]/', '', $nama);
                    $cleanNama = str_replace(' ', '_', $cleanNama);
                    $cleanKelas = preg_replace('/[^a-zA-Z0-9_ -]/', '', $kelas);
                    $cleanKelas = str_replace(' ', '_', $cleanKelas);
                    $cleanNamaTugas = preg_replace('/[^a-zA-Z0-9_ -]/', '', $namaTugas);
                    $cleanNamaTugas = str_replace(' ', '_', $cleanNamaTugas);

                    // Format filename as requested: TUGAS_<NIS>_<NAMA>_<KELAS>_<NAMA TUGAS>_<INDEX>.<extension>
                    // Add an index to the filename if there are multiple files
                    $newFileName = "TUGAS_{$cleanNis}_{$cleanNama}_{$cleanKelas}_{$cleanNamaTugas}_" . ($key + 1) . "." . $fileExtension;
                    $destPath = $uploadDir . $newFileName;

                    // Move the file to the destination directory
                    if (move_uploaded_file($fileTmpPath, $destPath)) {
                        $uploaded_files_paths[] = $destPath;
                        $total_files_uploaded++;
                    } else {
                        $response['message'] = 'Gagal memindahkan file ' . $originalFileName . ' ke direktori tujuan. Periksa izin folder "tugas/".';
                        echo json_encode($response);
                        exit();
                    }
                } else if ($_FILES['uploadTugas']['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    // Handle various upload errors for each file, but ignore UPLOAD_ERR_NO_FILE
                    $error_code = $_FILES['uploadTugas']['error'][$key];
                    $error_message = 'Kesalahan unggahan untuk file ' . $name . '. Kode error: ' . $error_code;
                    switch ($error_code) {
                        case UPLOAD_ERR_INI_SIZE:
                        case UPLOAD_ERR_FORM_SIZE:
                            $error_message = 'Ukuran file ' . $name . ' terlalu besar. Maksimum ' . ini_get('upload_max_filesize') . '.';
                            break;
                        case UPLOAD_ERR_PARTIAL:
                            $error_message = 'File ' . $name . ' hanya terunggah sebagian.';
                            break;
                        case UPLOAD_ERR_NO_TMP_DIR:
                            $error_message = 'Folder sementara tidak ditemukan untuk file ' . $name . '.';
                            break;
                        case UPLOAD_ERR_CANT_WRITE:
                            $error_message = 'Gagal menulis file ' . $name . ' ke disk.';
                            break;
                        case UPLOAD_ERR_EXTENSION:
                            $error_message = 'Unggahan file ' . $name . ' dihentikan oleh ekstensi PHP.';
                            break;
                    }
                    $response['message'] = $error_message;
                    echo json_encode($response);
                    exit();
                }
            }

            if ($total_files_uploaded > 0) {
                // Store all uploaded file paths as a comma-separated string
                $file_path = implode(",", $uploaded_files_paths);
            } else {
                $response['message'] = 'Tidak ada file yang berhasil diunggah.';
                echo json_encode($response);
                exit();
            }

        } else if (isset($_FILES['uploadTugas']) && $_FILES['uploadTugas']['error'] === UPLOAD_ERR_NO_FILE) {
             $response['message'] = 'Tidak ada file yang diunggah. Mohon pilih setidaknya satu file atau foto.';
             echo json_encode($response);
             exit();
        } else {
            $response['message'] = 'Terjadi kesalahan pada input file.';
            echo json_encode($response);
            exit();
        }
    }

    // Insert data into the database using a prepared statement for security
    // Ensure the order and type of parameters match the columns in your table
    $stmt = $conn->prepare("INSERT INTO tugas_dikirim (nis, nama, kelas, kode_guru, nama_tugas, jenis_tugas, file_path) VALUES (?, ?, ?, ?, ?, ?, ?)");

    if ($stmt === false) {
        $response['message'] = 'Gagal menyiapkan statement SQL: ' . $conn->error;
        echo json_encode($response);
        exit();
    }

    // 'sssssss' indicates all 7 parameters are strings
    $stmt->bind_param("sssssss", $nis, $nama, $kelas, $kodeGuru, $namaTugas, $jenisTugas, $file_path);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Tugas berhasil dikirim!';
    } else {
        $response['message'] = 'Gagal menyimpan data ke database: ' . $stmt->error;
    }

    $stmt->close();
} else {
    $response['message'] = 'Metode request tidak diizinkan.';
}

$conn->close();
echo json_encode($response);
?>
