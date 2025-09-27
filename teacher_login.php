<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Adjust this to your frontend domain in production

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$response = ['success' => false, 'message' => ''];

// Get JSON input from the request body
$input = file_get_contents('php://input');
$data = json_decode($input, true);

$username = $data['username'] ?? '';
$password = $data['password'] ?? '';

// --- HARDCODED CREDENTIALS FOR DEMO ---
// In a real application, you would query a database here
// and securely hash/verify passwords.

// Define valid users and their passwords
$users = [
    'guru' => 'Passw0rd', // Teacher credentials
    'admin' => 'Passw0rd'    // Admin credentials
];

if (isset($users[$username]) && $users[$username] === $password) {
    // For a real application, you would start a session here
    // session_start();
    // $_SESSION['logged_in_user'] = $username;
    // $_SESSION['user_role'] = ($username === 'admin') ? 'admin' : 'teacher'; // Assign role based on username

    $response['success'] = true;
    $response['message'] = 'Login berhasil!';
    // You might want to return the role to the frontend if needed for UI changes
    // $response['role'] = ($username === 'admin') ? 'admin' : 'teacher';
} else {
    $response['message'] = 'Username atau password salah.';
}

echo json_encode($response);
exit();
?>
