<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return !empty($_SESSION["logged_in"]) && $_SESSION["logged_in"] === true;
}

function get_user_role() {
    return $_SESSION["role"] ?? null;
}

function require_login() {
    if (!is_logged_in()) {
        redirect_to_login("login_required");
    }
}

function require_roles(array $allowed_roles) {
    if (!is_logged_in() || !in_array(get_user_role(), $allowed_roles, true)) {
        redirect_to_login("unauthorized");
    }
}

function require_admin() {
    require_roles(["admin"]);
}

function require_faculty() {
    require_roles(["faculty"]);
}

function require_student() {
    require_roles(["student"]);
}

function redirect_to_login($reason = "login_required") {
    if (!headers_sent()) {
        header("Location: ../../login.html?error=" . urlencode($reason));
    }
    exit();
}

function current_user() {
    return $_SESSION;
}
