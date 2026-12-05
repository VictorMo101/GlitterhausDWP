<?php

abstract class BaseAdminController {
    protected function requireAdmin() {
        if (!is_admin()) {
            redirect_to('index.php?page=home');
        }
    }

    protected function requireValidCsrf() {
        $token = $_POST['csrf_token'] ?? '';
        if (!csrf_validate($token)) {
            http_response_code(403);
            exit('Invalid form submission.');
        }
    }

    protected function flash($key, $message) {
        $_SESSION[$key] = $message;
    }

    protected function pullFlash($key) {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return $message;
    }
}
