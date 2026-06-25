<?php
// =============================================
// DATABASE CONFIGURATION
// =============================================
// Change these to match your InfinityFree MySQL settings
// Found in your InfinityFree control panel under MySQL Databases
// =============================================

define('DB_HOST', 'sql309.infinityfree.com'); // Your InfinityFree MySQL host
define('DB_USER', 'if0_42035923');             // Your MySQL username (epiz_XXXXXXX)
define('DB_PASS', 'EjqTr8xfMQjR');        // Your MySQL password
define('DB_NAME', 'if0_42035923_entrance');       // Your database name

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
?>
