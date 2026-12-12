<?php
	session_start();

	// Returns whether the session has an authenticated user ID.
	function logged_in() {
		return isset($_SESSION['user_id']);
	}

	// Returns whether the authenticated session belongs to an administrator.
	function is_admin() {
		return logged_in() && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
	}

	// Creates and returns the current session's CSRF token.
	function csrf_token() {
		if (!isset($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['csrf_token'];
	}

	// Compares a submitted CSRF token with the session token.
	function csrf_validate($token) {
		return isset($_SESSION['csrf_token'])
			&& is_string($token)
			&& hash_equals($_SESSION['csrf_token'], $token);
	}

	// Redirects anonymous users away from login-protected pages.
	function confirm_logged_in() {
		if (!logged_in()) {
			redirect_to("login.php");
		}
	}
?>