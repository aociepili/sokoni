<?php
// En-tête des pages sans menu (connexion...). Attend $pageTitle.
?>
<!DOCTYPE html>
<html lang="<?= e($pageLang ?? 'en') ?>">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= asset('vendors/feather/feather.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/mdi/css/materialdesignicons.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/ti-icons/css/themify-icons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/typicons/typicons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/simple-line-icons/css/simple-line-icons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/css/vendor.bundle.base.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/vertical-layout-light/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
  <link rel="shortcut icon" href="<?= asset('images/favicon.png') ?>" />
</head>

<body>
  <div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
