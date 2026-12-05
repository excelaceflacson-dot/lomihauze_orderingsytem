<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
// Top of the sign-in, password and error pages (no tabs).
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Lomi House</title>
    <link rel="icon" href="<?= e(asset('icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('lomi.css')) ?>">
</head>
<body class="tablecloth">
<main class="door">
