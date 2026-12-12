<?php

abstract class BaseAdminController {
    // Redirects non-administrator sessions away from admin pages.
    protected function requireAdmin() {
        if (!is_admin()) {
            redirect_to('index.php?page=home');
        }
    }

    // Rejects POST requests that do not contain a valid CSRF token.
    protected function requireValidCsrf() {
        $token = $_POST['csrf_token'] ?? '';
        if (!csrf_validate($token)) {
            http_response_code(403);
            exit('Invalid form submission.');
        }
    }

    // Stores a one-time message in the session.
    protected function flash($key, $message) {
        $_SESSION[$key] = $message;
    }

    // Reads and removes a one-time session message.
    protected function pullFlash($key) {
        $message = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);

        return $message;
    }
}
