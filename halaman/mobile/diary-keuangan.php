<?php
require_once __DIR__ . '/../../komponen/auth.php';
requireLogin();
$judulHalaman = 'Craft — Diary & Keuangan (Mobile)';
require_once __DIR__ . '/../../komponen/kepala.php';
header('Location: /stitch_personal_diary_finance_tracker/index.php');
exit;
