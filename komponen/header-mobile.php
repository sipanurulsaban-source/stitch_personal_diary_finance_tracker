<?php
$base = '/stitch_personal_diary_finance_tracker';
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$isDiary = str_contains($requestUri, '/diary-keuangan.php')
    || str_contains($requestUri, '/detail-edit-diary.php')
    || str_contains($requestUri, '/detail-diary.php')
    || str_contains($requestUri, '/index.php');
$isRecap = str_contains($requestUri, '/rekap-keuangan.php') || str_contains($requestUri, '/rekap.php');
$isActivityRecap = str_contains($requestUri, '/rekap-aktivitas.php');
$isSettings = str_contains($requestUri, '/pengaturan-pengingat.php') || str_contains($requestUri, '/pengaturan.php');
$drawerLink = 'flex items-center gap-3 rounded-xl px-3 py-3 font-body text-label-lg';
?>
<header class="craft-mobile-header md:hidden">
  <button id="mobile-menu-button" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="mobile-drawer" class="craft-mobile-hamburger">
    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">menu</span>
  </button>
  <img src="<?= $base ?>/aset/logo.svg" alt="Logo Craft" class="shrink-0" style="width:36px;height:36px;min-width:36px;object-fit:contain;">
</header>

<div id="mobile-drawer-backdrop" class="craft-mobile-backdrop md:hidden" aria-hidden="true"></div>
<aside id="mobile-drawer" class="craft-mobile-drawer fixed inset-y-0 left-0 z-50 w-72 flex-col bg-white md:hidden" aria-label="Menu navigasi mobile" aria-hidden="true">
  <div class="craft-mobile-drawer-top">
    <div class="craft-mobile-drawer-brand">
      <img src="<?= $base ?>/aset/logo.svg" alt="Craft" class="shrink-0" style="width:32px;height:32px;min-width:32px;object-fit:contain;">
      <span class="craft-mobile-drawer-brand-name">Craft</span>
    </div>
    <button id="mobile-drawer-close" type="button" aria-label="Tutup menu" class="craft-mobile-drawer-close">
      <span aria-hidden="true">&times;</span>
    </button>
  </div>

  <nav class="craft-mobile-drawer-menu" aria-label="Navigasi utama">
    <a href="<?= $base ?>/index.php" class="<?= $drawerLink ?> <?= $isDiary ? 'craft-mobile-menu-active' : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu_book</span>
      Diary
    </a>
    <a href="<?= $base ?>/rekap.php" class="<?= $drawerLink ?> <?= $isRecap ? 'craft-mobile-menu-active' : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance_wallet</span>
      Rekap Keuangan
    </a>
    <a href="<?= $base ?>/rekap-aktivitas.php" class="<?= $drawerLink ?> <?= $isActivityRecap ? 'craft-mobile-menu-active' : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">checklist</span>
      Rekap Aktivitas
    </a>
    <a href="<?= $base ?>/pengaturan.php" class="<?= $drawerLink ?> <?= $isSettings ? 'craft-mobile-menu-active' : '' ?>">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">settings</span>
      Pengaturan
    </a>
  </nav>

  <form method="post" action="<?= $base ?>/keluar.php" class="craft-mobile-drawer-footer">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 font-body text-label-lg text-light-on-surface-variant hover:bg-expense-container">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
      Keluar
    </button>
  </form>
  <p class="mt-2 text-center font-mono text-[10px] leading-4 text-light-on-surface-variant">
    Craft v1.0 &bull; Designed &amp; Built by Sipa Nurul Sa'ban
  </p>
</aside>
