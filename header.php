<?php
// includes/header.php
require_once __DIR__ . '/../config/database.php';
ensureSession();
cekLogin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SINTA - <?= e($pageTitle ?? 'Dashboard') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        butter: {
                            50:  '#fffdf5',
                            100: '#fdf7df',
                            200: '#faeab8',
                            300: '#f3d782',
                            400: '#e6c567',
                        },
                        cocoa: {
                            950: '#1f1510',
                            900: '#2e2019',
                            800: '#453026',
                            700: '#5d4234',
                            600: '#755544',
                            400: '#b39582',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-butter-50 text-cocoa-950 min-h-screen flex flex-col">
<div class="flex flex-1">