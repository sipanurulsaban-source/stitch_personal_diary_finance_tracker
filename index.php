<?php
header('Content-Type: text/html; charset=UTF-8');
$requireAuth = __DIR__ . '/komponen/auth.php';
require_once $requireAuth;
requireLogin();
$judulHalaman = 'Craft — Diary & Keuangan';
require_once __DIR__ . '/komponen/kepala.php';
require __DIR__ . '/template/desktop/diary-keuangan.html';
