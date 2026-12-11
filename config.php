<?php
// config.php - database connection ar helper function

// Age 3307 (Workbench MySQL80), na pele 3306 (XAMPP MySQL) e connect kore
$host    = "127.0.0.1";
$dbname  = "project_dbms";
$user    = "root";
$servers = [
    ["port" => "3307", "password" => "ratul26"],
    ["port" => "3306", "password" => ""],
];

$pdo = null;
$lastError = "";
foreach ($servers as $s) {
    try {
        $pdo = new PDO(
            "mysql:host=$host;port=" . $s["port"] . ";dbname=$dbname;charset=utf8mb4",
            $user,
            $s["password"],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        break;
    } catch (PDOException $e) {
        $lastError .= "Port " . $s["port"] . ": " . $e->getMessage() . "\n";
    }
}
if ($pdo === null) {
    die("<!DOCTYPE html><meta charset='UTF-8'>
         <body style=\"font-family:Segoe UI,Arial,sans-serif;background:#faf6ea;color:#2b3318;max-width:640px;margin:60px auto;padding:0 20px\">
         <h3>Cannot connect to the database</h3>
         <p style=\"line-height:1.7;margin:10px 0\">1) Check that MySQL is running.<br>
            2) Check the password and ports in config.php.<br>
            3) Check that the project_dbms database and tables exist (run database.sql).</p>
         <pre style=\"background:#fffdf7;border:1px solid #e8dfc7;border-radius:10px;padding:12px;white-space:pre-wrap\">" . htmlspecialchars($lastError) . "</pre></body>");
}

$AVAILABILITY    = ["Available", "Unavailable"];
$PAYMENT_METHODS = ["bKash", "Nagad"];
$ROLES           = ["customer", "admin"];

// Late fine rate (0.5 = daily rent er 50%)
$FINE_RATE = 0.5;

function e($value) {
    return htmlspecialchars((string)$value);
}

function taka($value) {
    $v = (float)$value;
    return ($v == (int)$v) ? number_format($v, 0) : number_format($v, 2);
}

function post($key) {
    $v = trim($_POST[$key] ?? '');
    return ($v === '') ? null : $v;
}

function go($page, $message, $type = "ok") {
    header("Location: $page?$type=" . urlencode($message));
    exit;
}
