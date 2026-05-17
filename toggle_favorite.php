<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$return_url = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';

if ($id > 0) {
    $favorites = isset($_COOKIE['favorites']) ? json_decode($_COOKIE['favorites'], true) : [];
    
    if (!is_array($favorites)) {
        $favorites = [];
    }

    if (in_array($id, $favorites)) {
        // Remove from favorites
        $favorites = array_diff($favorites, [$id]);
    } else {
        // Add to favorites
        $favorites[] = $id;
    }

    // Re-index array
    $favorites = array_values($favorites);

    // Save cookie for 30 days
    setcookie('favorites', json_encode($favorites), time() + (86400 * 30), "/");
}

header("Location: " . $return_url);
exit;
?>
