<?php
/*
 * header.php - top bar (brand + menu) and flash messages on every page.
 * $pageTitle and $active come from the page file.
 */
$active = $active ?? "";
function nav_link($file, $label, $key, $active) {
    $cls = ($active === $key) ? ' class="current" aria-current="page"' : '';
    echo "<a href=\"$file\"$cls>$label</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? "Smart Rental") ?> · Smart Rental</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css?v=<?= @filemtime(__DIR__ . "/style.css") ?>">
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <a class="brand" href="index.php">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="#fffdf7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 19c0-8 5-14 15-15 0 10-6 15-14 15"/><path d="M5 19c2.5-4 5.5-7.5 10-10"/></svg>
        </span>
        <span class="brand-text"><strong>Smart Rental</strong><span>Item Management System</span></span>
      </a>
      <nav class="nav">
        <?php
        nav_link("index.php",   "Dashboard",  "dashboard", $active);
        nav_link("users.php",   "Users",      "users",     $active);
        nav_link("items.php",   "Items",      "items",     $active);
        nav_link("rent.php",    "New Rental", "rent",      $active);
        nav_link("rentals.php", "Rentals",    "rentals",   $active);
        ?>
      </nav>
    </div>
  </header>

  <main class="container">
    <?php
    if (isset($_GET['ok']))    echo '<div class="flash ok" role="status">'    . e($_GET['ok'])    . '</div>';
    if (isset($_GET['error'])) echo '<div class="flash error" role="alert">' . e($_GET['error']) . '</div>';
    ?>
