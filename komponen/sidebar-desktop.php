<?php
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$base = '/stitch_personal_diary_finance_tracker';
$isDiary = str_contains($requestUri, '/diary-keuangan.php')
    || str_contains($requestUri, '/detail-edit-diary.php')
    || str_contains($requestUri, '/detail-diary.php')
    || ($requestUri === $base . '/' || str_ends_with($requestUri, '/index.php'));
$isRecap = str_contains($requestUri, '/rekap-keuangan.php') || str_contains($requestUri, '/rekap.php');
$isActivityRecap = str_contains($requestUri, '/rekap-aktivitas.php');
$isSettings = str_contains($requestUri, '/pengaturan-pengingat.php') || str_contains($requestUri, '/pengaturan.php');

$linkClass = 'flex items-center gap-3 px-3 py-2.5 rounded-xl font-body text-label-lg text-light-on-surface-variant hover:bg-[#FFF5F5] transition-colors';
$activeClass = 'bg-[#F7D6D0] text-light-on-surface';
?>
<aside class="craft-sidebar fixed top-0 left-0 z-40 h-screen w-64 shrink-0 flex-col border-r border-light-outline-variant bg-white px-4 pb-5 pt-8">
  <a href="<?= $base ?>/index.php" class="flex items-center gap-3 px-2" aria-label="Craft">
    <img src="<?= $base ?>/aset/logo.svg" alt="Logo Craft" class="shrink-0 rounded-xl border border-light-outline-variant" style="width:40px;height:40px;min-width:40px;object-fit:contain;">
    <div>
      <span class="block font-headline text-headline-md text-light-on-surface">Craft</span>
      <span class="block font-body text-label-sm text-light-on-surface-variant">Diary Harian &amp; Catatan Keuangan</span>
    </div>
  </a>

  <nav class="mt-6 flex flex-1 flex-col gap-1.5" aria-label="Navigasi utama">
    <a href="<?= $base ?>/index.php" class="<?= $linkClass ?> <?= $isDiary ? $activeClass : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu_book</span>
      Diary
    </a>
    <a href="<?= $base ?>/rekap.php" class="<?= $linkClass ?> <?= $isRecap ? $activeClass : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance_wallet</span>
      Rekap Keuangan
    </a>
    <a href="<?= $base ?>/rekap-aktivitas.php" class="<?= $linkClass ?> <?= $isActivityRecap ? $activeClass : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">checklist</span>
      Rekap Aktivitas
    </a>
    <a href="<?= $base ?>/pengaturan.php" class="<?= $linkClass ?> <?= $isSettings ? $activeClass : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">settings</span>
      Pengaturan
    </a>
  </nav>

  <form method="post" action="<?= $base ?>/keluar.php" class="pt-4 border-t border-light-outline-variant">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" class="flex w-full items-center gap-3 px-3 py-2.5 rounded-xl font-body text-label-lg text-light-on-surface-variant hover:bg-expense-container transition-colors">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
      Keluar
    </button>
  </form>
  <p class="mt-3 text-center font-mono text-[10px] leading-4 text-light-on-surface-variant">
    Craft v1.0 &bull; Designed &amp; Built by Sipa Nurul Sa'ban
  </p>
</aside>
