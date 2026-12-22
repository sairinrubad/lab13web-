<?php
ini_set('display_errors','0'); ini_set('log_errors','1'); error_reporting(E_ALL);
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax']);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
function db(): mysqli {
    static $c;
    if (!$c) { $c = new mysqli(getenv('DB_HOST')?:'localhost', getenv('DB_USER')?:'root', getenv('DB_PASS')?:'', 'lab10web'); $c->set_charset('utf8mb4'); }
    return $c;
}
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
