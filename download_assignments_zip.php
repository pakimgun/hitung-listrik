<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for file download (these will be overridden if JSON error is sent)
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="tugas_terpilih.zip"');
header('Pragma: no-cache');
header('Expires: 0');

$response = ['success' => false, 'message' => ''];
$zipFileName = ''; // Initialize to ensure it's always defined for unlink

try {
    // --- AUTHENTICATION CHECK ---
    // For demo, we check a custom header. In real app, use sessions or JWT.
    if (!isset($_SERVER['HTTP_X_AUTH_TOKEN']) || $_SERVER['HTTP_X_AUTH_TOKEN'] !== 'true') {
        // If not authenticated, send 401 Unauthorized status
        http_response_code(401);
        header('Content-Type: application/json'); // Override previous header
        header_remove('Content-Disposition');
        header_remove('Pragma');
        header_remove('Expires');
        $response['message'] = 'Tidak Terautentikasi. Mohon login kembali.';
        echo json_encode($response);
        exit();
    }
    // --- END AUTHENTICATION CHECK ---

    // Check if ZipArchive extension is available
    if (!extension_loaded('zip')) {
        throw new Exception('Ekstensi PHP ZipArchive tidak diaktifkan. Mohon aktifkan di php.ini Anda.');
    }

    // Get file paths from POST request (JSON body)
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $filePaths = $data['filePaths'] ?? [];

    if (empty($filePaths)) {
        throw new Exception('Tidak ada file yang dipilih untuk diunduh. Mohon pilih setidaknya satu tugas.');
    }

    $zip = new ZipArchive();
    $zipFileName = tempnam(sys_get_temp_dir(), 'tugas_zip_'); // Create a temporary file for the ZIP

    if ($zip->open($zipFileName, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        throw new Exception('Gagal membuka file ZIP untuk penulisan.');
    }

    $uploadDir = realpath('tugas/'); // Get absolute path of the upload directory

    foreach ($filePaths as $filePath) {
        // Sanitize path to prevent directory traversal issues
        $absoluteFilePath = realpath($filePath); // Get absolute path of the requested file
        
        // Ensure the file exists and is within the allowed 'tugas/' directory
        if ($absoluteFilePath && strpos($absoluteFilePath, $uploadDir) === 0 && file_exists($absoluteFilePath)) {
            // Get the base name of the file to use inside the ZIP
            $fileNameInZip = basename($absoluteFilePath);
            if (!$zip->addFile($absoluteFilePath, $fileNameInZip)) {
                error_log("Gagal menambahkan file ke ZIP: " . $absoluteFilePath);
            }
        } else {
            error_log("File tidak ditemukan atau di luar direktori yang diizinkan: " . $filePath . " (Absolute: " . ($absoluteFilePath ?: 'N/A') . ")");
        }
    }
    $zip->close();

    // Check if the ZIP file was actually created and is not empty
    if (file_exists($zipFileName) && filesize($zipFileName) > 0) {
        // Disable error display before sending binary content
        ini_set('display_errors', 0);
        readfile($zipFileName); // Output the ZIP file
    } else {
        throw new Exception('Gagal membuat file ZIP atau tidak ada file yang valid untuk di-ZIP.');
    }

} catch (Exception $e) {
    // If an error occurred, override headers to send JSON error response
    header('Content-Type: application/json');
    // Clear any previously set file download headers
    header_remove('Content-Disposition');
    header_remove('Pragma');
    header_remove('Expires');

    $response['message'] = $e->getMessage();
    echo json_encode($response);
} finally {
    // Always attempt to delete the temporary ZIP file
    if (file_exists($zipFileName)) {
        unlink($zipFileName);
    }
}

// Exit to prevent any further output that might corrupt the ZIP file
exit();
?>
