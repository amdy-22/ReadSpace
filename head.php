<?php
// head.php - en-tete HTML partage. Charge le CSS unique app.css.
// Avant l'include : $pageTitle (string), $bodyClass (string, optionnel),
//                   $pageHead (HTML optionnel a injecter dans <head>).
$rs_base   = defined('BASE_URL') ? BASE_URL : '';
$pageTitle = $pageTitle ?? 'ReadSpace';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700&family=Lora:ital,wght@0,400;0,500;1,400&family=Syne:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= $rs_base ?>/css/app.css">
<?php if (!empty($pageHead)) echo $pageHead; ?>
</head>
<body<?= $bodyClass ? ' class="' . htmlspecialchars($bodyClass, ENT_QUOTES) . '"' : '' ?>>
