<?php
// DB qosulma ayarlari
$host = '127.0.0.1';
$db   = 'turbo_az_db';
$user = 'root';
$pass = ''; // wamp/xampp-da default bow olur
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // eger db yoxdursa ozu yaratsin
    try {
        $dsn_no_db = "mysql:host=$host;charset=$charset";
        $pdo = new PDO($dsn_no_db, $user, $pass, $options);
        
        // database.sql oxuyub ise saliriq
        $sql = file_get_contents(__DIR__ . '/database.sql');
        if ($sql !== false) {
            $pdo->exec($sql);
            // tezeden asililiq edirik
            $pdo = new PDO($dsn, $user, $pass, $options);
        } else {
            throw new Exception("database.sql fayli tapilmadi qardaw");
        }
    } catch (\PDOException $e2) {
        die("Bazaya qosulmadi: " . $e2->getMessage());
    } catch (Exception $e3) {
        die("Problem var: " . $e3->getMessage());
    }
}
?>
