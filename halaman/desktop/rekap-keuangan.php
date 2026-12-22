<?php
require_once __DIR__ . '/../../komponen/auth.php';
requireLogin();
$judulHalaman = 'Craft — Rekap Keuangan Bulanan';
require_once __DIR__ . '/../../komponen/kepala.php';
header('Location: /stitch_personal_diary_finance_tracker/rekap.php');
exit;
