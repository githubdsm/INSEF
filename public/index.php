<?php

declare(strict_types=1);

use Insef\Http\Http;

/** @var Insef\Config\AppConfig $config */
$config = require dirname(__DIR__) . '/src/bootstrap.php';

Http::securityHeaders(true);
header('Cache-Control: no-cache');
header('Content-Type: text/html; charset=utf-8');

$base = htmlspecialchars($config->basePath, ENT_QUOTES, 'UTF-8');
$asset = static function (string $file) use ($base): string {
    $v = (string) @filemtime(__DIR__ . '/assets/' . $file);
    return $base . '/assets/' . $file . '?v=' . $v;
};
?><!DOCTYPE html>
<html lang="es" data-base="<?= $base ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Inteligencia Comercial · Seguros y Financiamiento</title>
<link rel="stylesheet" href="<?= $asset('css/app.css') ?>">
<link rel="stylesheet" href="<?= $asset('css/print.css') ?>" media="print">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%23c8102e'/%3E%3Cpath d='M8 22V14M14 22V9M20 22v-6M26 22V12' stroke='white' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
</head>
<body>
<header class="top">
  <div class="logo" aria-hidden="true">SF</div>
  <div class="brand"><b>Sistema de Inteligencia Comercial</b><span>Seguros y Financiamiento</span></div>
  <div class="sync">
    <span class="pill" id="syncPill"><i class="dot" id="syncDot"></i><span id="syncText">Cargando…</span></span>
    <button class="btn" id="refreshBtn" type="button">Actualizar información</button>
  </div>
</header>
<nav id="nav" aria-label="Módulos">
  <a href="?v=panel" data-v="panel">Panel general</a>
  <a href="?v=bancos" data-v="bancos">Bancos</a>
  <a href="?v=creditos" data-v="creditos">Créditos por carrocería</a>
  <a href="?v=seguros" data-v="seguros">Seguros</a>
  <a href="?v=bhbb" data-v="bhbb">BH&amp;BB</a>
  <a href="?v=catalogos" data-v="catalogos">Catálogos</a>
  <a href="?v=estado" data-v="estado">Estado de actualización</a>
</nav>
<div class="fb" id="filterBar" hidden></div>
<div id="printHead" class="printhead"></div>
<main id="app"><p class="empty">Cargando información…</p></main>
<div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
<noscript><p class="empty">Este sistema requiere JavaScript habilitado.</p></noscript>
<script type="module" src="<?= $asset('js/app.js') ?>"></script>
</body>
</html>
