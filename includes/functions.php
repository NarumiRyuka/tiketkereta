<?php
function is_logged() {
    return isset($_SESSION['user']) && isset($_SESSION['user']['id_user']);
}

function is_admin() {
    return is_logged() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit;
}
?>