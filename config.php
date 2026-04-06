<?php
function getDB($dbname) {
    $host = 'localhost';
    $user = 'root';
    $pass = '';
    $conn = new mysqli($host, $user, $pass, $dbname);
    if ($conn->connect_error) {
        die("Conexiune esuata: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
    return $conn;
}
define('DB_PACIENTI',     'db_pacienti');
define('DB_INVESTIGATII', 'db_investigatii');
define('DB_REZULTATE',    'db_rezultate');
?>
