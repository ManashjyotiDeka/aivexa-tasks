<?php
/**
 * Page header.  Set before including:
 *   $pageTitle  string   title shown in the app bar
 *   $activeTab  string   tasks | new | users | me
 *   $backUrl    ?string  show a back arrow instead of the logo
 */
$me        = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$activeTab = $activeTab ?? '';
$backUrl   = $backUrl ?? null;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#4338ca">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
<link rel="manifest" href="assets/manifest.json">
<link rel="icon" href="assets/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="assets/icon.svg">
<link rel="stylesheet" href="assets/app.css?v=1">
</head>
<body class="<?= $me ? 'has-nav' : '' ?>">

<header class="appbar">
  <?php if ($backUrl): ?>
    <a class="icon-btn" href="<?= e($backUrl) ?>" aria-label="Back">
      <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
    </a>
  <?php else: ?>
    <span class="brand-mark" aria-hidden="true">A</span>
  <?php endif; ?>
  <div class="appbar-title">
    <h1><?= e($pageTitle) ?></h1>
    <?php if (!$backUrl): ?><small><?= e(COMPANY) ?></small><?php endif; ?>
  </div>
  <?php if ($me): ?>
    <a class="avatar avatar-sm" href="profile.php" style="--h:<?= avatar_hue($me['full_name']) ?>"
       title="<?= e($me['full_name']) ?>"><?= e(initials($me['full_name'])) ?></a>
  <?php endif; ?>
</header>

<?php $flashes = take_flashes(); if ($flashes): ?>
<div class="toasts" id="toasts">
  <?php foreach ($flashes as $f): ?>
    <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="page">
