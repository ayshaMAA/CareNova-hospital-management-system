<?php
// ---- Database settings: change these when you host the site ----
$DB_HOST = 'localhost';
$DB_NAME = 'hms';
$DB_USER = 'root';
$DB_PASS = '';
$DEBUG   = true;            // true while developing. Set to false on the live website!

// ---- Hospital name: change it here and it updates everywhere ----
define('HOSPITAL_NAME',  'CareNova Hospital');
define('HOSPITAL_SHORT', 'CareNova');

ini_set('display_errors', $DEBUG ? '1' : '0');     // never show errors to visitors on a live site
error_reporting(E_ALL);
date_default_timezone_set('Asia/Colombo');         // so "today" and "in the past" use Sri Lanka time

// ---- Security headers ----
header('X-Frame-Options: SAMEORIGIN');             // stops other sites framing ours (clickjacking)
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// ---- Session ----
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Database connection failed. Check the settings in config.php.');
}

require __DIR__ . '/includes/functions.php';

// ---- On every request: session timeout + re-check the user in the database ----
if (!empty($_SESSION['user'])) {
    if (time() - ($_SESSION['last_activity'] ?? time()) > 1800) {          // 30 minutes idle
        $_SESSION = [];
        flash('warning', 'Your session expired. Please log in again.');
    } else {
        $_SESSION['last_activity'] = time();
        $u = $pdo->prepare('SELECT id, name, username, role FROM users WHERE id = ?');
        $u->execute([$_SESSION['user']['id']]);
        if ($row = $u->fetch()) {
            $_SESSION['user'] = $row;                                      // picks up role changes immediately
        } else {
            $_SESSION = [];                                                // account was deleted
            flash('danger', 'Your account no longer exists.');
        }
    }
}
