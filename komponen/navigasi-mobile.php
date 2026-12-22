<?php
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$base = '/stitch_personal_diary_finance_tracker';
$isDiary = str_contains($requestUri, '/diary-keuangan.php')
    || str_contains($requestUri, '/detail-edit-diary.php');
$isRecap = str_contains($requestUri, '/rekap-keuangan.php');
$isSettings = str_contains($requestUri, '/pengaturan-pengingat.php');
?>
<nav class="craft-mobile-nav fixed inset-x-0 bottom-0 z-50 items-center justify-around border-t border-light-outline-variant bg-white px-2 pb-[max(8px,env(safe-area-inset-bottom))] pt-2 md:hidden" aria-label="Navigasi utama">
  <a href="<?= $base ?>/index.php" class="flex min-w-[72px] flex-col items-center gap-0.5 rounded-xl px-2 py-1 <?= $isDiary ? 'bg-light-primary-container text-light-primary' : 'text-light-on-surface-variant' ?>">
    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu_book</span>
    <span class="font-body text-label-sm">Diary</span>
  </a>
  <a href="<?= $base ?>/rekap.php" class="flex min-w-[72px] flex-col items-center gap-0.5 rounded-xl px-2 py-1 <?= $isRecap ? 'bg-light-primary-container text-light-primary' : 'text-light-on-surface-variant' ?>">
    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">account_balance_wallet</span>
    <span class="font-body text-label-sm">Rekap</span>
  </a>
  <a href="<?= $base ?>/pengaturan.php" class="flex min-w-[72px] flex-col items-center gap-0.5 rounded-xl px-2 py-1 <?= $isSettings ? 'bg-light-primary-container text-light-primary' : 'text-light-on-surface-variant' ?>">
    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">settings</span>
    <span class="font-body text-label-sm">Pengaturan</span>
  </a>
</nav>
