<?php
declare(strict_types=1);

$pageTitle = $title ?? 'Receipt';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle); ?></title>
    <style>
        :root {
            color-scheme: light;
        }

        body {
            margin: 0;
            padding: 24px;
            background: #f6f7fb;
            color: #1a1f2b;
            font-family: "Courier New", Courier, monospace;
            line-height: 1.45;
        }

        @media print {
            @page {
                size: 58mm auto;
                margin: 0;
            }

            html,
            body {
                width: 58mm;
            }

            body {
                margin: 0;
                padding: 0;
                background: #ffffff;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <?= $content; ?>
</body>
</html>
