<?php
/**
 * Header component - Incluido en todas las páginas del dashboard
 */
require_once __DIR__ . '/../classes/Auth.php';
Auth::requireLogin();
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="PagAlumnosP - Sistema de Retención de Alumnos">
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?>PagAlumnosP</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app-layout">
