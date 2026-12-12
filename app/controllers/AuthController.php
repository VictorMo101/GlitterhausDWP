<?php
// Coordinates authentication forms, User model CRUD, session state, and login/profile views.
class AuthController {
    private const MIN_PASSWORD_LENGTH = 8;
    private const PASSWORD_REQUIREMENTS_MESSAGE =
        'Password must be at least 8 characters and include an uppercase letter, a number, and a special symbol.';

    private $user;

    // Creates the controller and stores the User model used for account CRUD.
    public function __construct($user) {
        $this->user = $user;
    }

    // Validates password length and character requirements; this method performs no CRUD.
    private function passwordMeetsRequirements($password) {
        $characterCount = preg_match_all('/./us', $password);

        return $characterCount !== false
            && $characterCount >= self::MIN_PASSWORD_LENGTH
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1
            && preg_match('/[^A-Za-z0-9\s]/', $password) === 1;
    }

    // Logs in a user by reading account credentials with findByUsername(), then creates the session.
    public function login() {
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim($_POST['user'] ?? '');
            $password = $_POST['pass'] ?? '';
            $foundUser = $this->user->findByUsername($username);

            if ($foundUser && password_verify($password, $foundUser['passwordHash'])) {
                $_SESSION['user_id'] = $foundUser['userId'];
                $_SESSION['user'] = $foundUser['username'];
                $_SESSION['is_admin'] = (bool) $foundUser['isAdmin'];
                redirect_to('index.php?page=home');
            }

            $message = 'Username/password combination incorrect.';
        } elseif (isset($_GET['logout'])) {
            $message = 'You are now logged out.';
        }

        require __DIR__ . '/../views/login.php';
    }

    // Registers a new account: validates the form and uses create() to insert a user record (Create).
    public function register() {
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_POST['user'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['pass'] ?? '';

            if (!is_string($username) || !is_string($email) || !is_string($password)) {
                $message = 'Please provide a username, valid email, and password.';
            } else {
                $username = trim($username);
                $email = trim($email);

                if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                    $message = 'Please provide a username, valid email, and password.';
                } elseif (!$this->passwordMeetsRequirements($password)) {
                    $message = self::PASSWORD_REQUIREMENTS_MESSAGE;
                } else {
                    try {
                        $this->user->create($username, $email, $password);
                        redirect_to('index.php?page=login');
                    } catch (PDOException $exception) {
                        $message = 'That username or email is already in use.';
                    }
                }
            }
        }

        require __DIR__ . '/../views/register.php';
    }

    // Displays and manages a signed-in user's profile:
    // findById() reads the account, updateAccount() updates it (Update),
    // and deleteAccount() removes it (Delete).
    public function profile() {
        if (!logged_in()) {
            redirect_to('index.php?page=login');
        }

        $userId = (int) $_SESSION['user_id'];
        $account = $this->user->findById($userId);
        if (!$account) {
            $this->logout();
        }

        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_validate($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                exit('Invalid form submission.');
            }

            $currentPassword = $_POST['current_password'] ?? '';
            if (!is_string($currentPassword)
                || !password_verify($currentPassword, $account['passwordHash'])) {
                $message = 'Your current password is incorrect.';
            } else {
                $action = $_POST['action'] ?? '';

                if ($action === 'save_changes') {
                    $username = $_POST['username'] ?? '';
                    $email = $_POST['email'] ?? '';
                    $newPassword = $_POST['new_password'] ?? '';
                    $confirmPassword = $_POST['confirm_password'] ?? '';

                    if (!is_string($username) || !is_string($email)
                        || !is_string($newPassword) || !is_string($confirmPassword)) {
                        $message = 'Please provide valid account details.';
                    } else {
                        $username = trim($username);
                        $email = trim($email);

                        if ($username === '' || strlen($username) > 50
                            || !filter_var($email, FILTER_VALIDATE_EMAIL)
                            || strlen($email) > 255) {
                            $message = 'Please provide a username (up to 50 characters) and a valid email.';
                        } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
                            $message = 'Make sure both new-password fields match.';
                        } elseif ($newPassword === '' && $confirmPassword !== '') {
                            $message = 'Enter a new password in both password fields, or leave both blank.';
                        } elseif ($newPassword !== '' && !$this->passwordMeetsRequirements($newPassword)) {
                            $message = self::PASSWORD_REQUIREMENTS_MESSAGE;
                        } elseif ($this->user->usernameExistsForOtherUser($username, $userId)) {
                            $message = 'That username is already in use.';
                        } else {
                            try {
                                $this->user->updateAccount(
                                    $userId,
                                    $username,
                                    $email,
                                    $newPassword === '' ? null : $newPassword
                                );
                                $_SESSION['user'] = $username;
                                $message = $newPassword === ''
                                    ? 'Your account details have been updated.'
                                    : 'Your account details and password have been updated.';
                            } catch (PDOException $exception) {
                                error_log('Account profile update failed: ' . $exception->getMessage());
                                $message = 'Unable to update your profile. The email may already be in use.';
                            }
                        }
                    }
                } elseif ($action === 'delete_account') {
                    try {
                        if ($this->user->deleteAccount($userId)) {
                            $this->logout();
                        }

                        $message = 'Your account could not be found.';
                    } catch (PDOException $exception) {
                        error_log('Account deletion failed: ' . $exception->getMessage());
                        $message = 'Your account could not be deleted. Please try again.';
                    }
                } else {
                    $message = 'Choose a valid profile action.';
                }
            }
        }

        $account = $this->user->findById($userId);
        if (!$account) {
            $this->logout();
        }

        if (($_POST['action'] ?? '') === 'save_changes') {
            if (is_string($_POST['username'] ?? null)) {
                $account['username'] = trim($_POST['username']);
            }
            if (is_string($_POST['email'] ?? null)) {
                $account['email'] = trim($_POST['email']);
            }
        }

        require __DIR__ . '/../views/profile.php';
    }

    // Ends the user's authenticated session and redirects to the login page; this does not delete account data.
    public function logout() {
		// Clear the current user's session data.
		$_SESSION = array();

		// Expire the session cookie when it exists.
		if(isset($_COOKIE[session_name()])) {
			setcookie(session_name(), '', time()-42000, '/');
		}

		// Destroy the server-side session, then return to the login page.
		session_destroy();

		redirect_to("index.php?page=login&logout=1");
    }
}