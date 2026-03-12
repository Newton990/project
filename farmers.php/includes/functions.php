<?php
function redirect($url) {
    header("Location: $url");
    exit();
}

function formatPrice($price) {
    return 'KSh ' . number_format($price, 0);
}
?>
