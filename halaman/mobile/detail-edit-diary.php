<?php
require_once __DIR__ . '/../../komponen/auth.php';
requireLogin();
$judulHalaman = 'Craft — Detail & Edit Diary (Mobile)';
require_once __DIR__ . '/../../komponen/kepala.php';
header('Location: /stitch_personal_diary_finance_tracker/detail-diary.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
exit;
