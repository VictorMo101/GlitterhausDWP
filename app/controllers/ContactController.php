<?php
class ContactController {
    private $mailer;

    // Stores the mailer used to send contact messages.
    public function __construct($mailer) {
        $this->mailer = $mailer;
    }

    // Starts a new contact form session and renders the form (no CRUD).
    public function contact() {
        // Bind each rendered form to one session and timestamp to detect replays and fast submissions.
        $_SESSION['contact_form_token'] = bin2hex(random_bytes(32));
        $_SESSION['contact_form_created_at'] = time();
        require __DIR__ . '/../views/contact.php';
    }

    // Sends the supplied message.
    public function send() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('index.php?page=contact');
        }

        $firstname = $this->postString('first');
        $lastname = $this->postString('last');
        $email = $this->postString('email');
        $subject = $this->postString('subject');
        $message = $this->postString('message');
        $result = null;

        // Check the CSRF token and one-time session token before handling submitted content.
        if (!csrf_validate($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            $result = $this->contactError(
                'ERROR 006 // REQUEST REJECTED',
                'Please reload the form',
                'This request could not be verified. Open the contact form and try again.'
            );
        } else {
            $formToken = $_POST['contact_form_token'] ?? '';
            $storedToken = $_SESSION['contact_form_token'] ?? '';
            $createdAt = $_SESSION['contact_form_created_at'] ?? null;
            $validToken = is_string($formToken)
                && is_string($storedToken)
                && hash_equals($storedToken, $formToken)
                && is_int($createdAt);

            if (!$validToken) {
                http_response_code(403);
                $result = $this->contactError(
                    'ERROR 006 // REQUEST REJECTED',
                    'Form already used',
                    'This form has expired or was already submitted. Open a new contact form to continue.'
                );
            } else {
                // Consume the token even when later checks fail, so the same POST cannot be replayed.
                unset($_SESSION['contact_form_token'], $_SESSION['contact_form_created_at']);
                $formAge = time() - $createdAt;

                // Reject bot-like instant submissions and forms left open for too long.
                if ($formAge < 3 || $formAge > 3600) {
                    http_response_code(422);
                    $result = $this->contactError(
                        'ERROR 007 // REQUEST REJECTED',
                        'Please try again',
                        'The form was submitted too quickly or expired. Open a fresh contact form and try again.'
                    );
                // The off-screen honeypot should stay empty; real users do not interact with it.
                } elseif (!is_string($_POST['website'] ?? null)
                    || trim($_POST['website']) !== ''
                    || $this->postString('submit') !== '1') {
                    http_response_code(422);
                    $result = $this->contactError(
                        'ERROR 007 // REQUEST REJECTED',
                        'Request not accepted',
                        'We could not accept this request. Please use the contact form and try again.'
                    );
                } else {
                    $result = $this->validateContact(
                        $firstname,
                        $lastname,
                        $email,
                        $subject,
                        $message
                    );

                    if ($result === null) {
                        $lastAttempt = $_SESSION['contact_last_attempt_at'] ?? 0;
                        // Use the session, not the IP.
                        if (is_int($lastAttempt) && time() - $lastAttempt < 30) {
                            http_response_code(429);
                            $result = $this->contactError(
                                'ERROR 008 // PLEASE WAIT',
                                'Message not sent yet',
                                'Please wait a short time before sending another message from this browser session.'
                            );
                        } else {
                            $_SESSION['contact_last_attempt_at'] = time();
                            $body = "$message\n\nE-mail: $email";
                            if ($this->mailer->send($subject, $body, $email)) {
                                $result = [
                                    'code' => 'SUCCESS 200 // TRANSMISSION SENT',
                                    'title' => 'Message sent',
                                    'message' => 'Thanks, ',
                                    'name' => $firstname . ' ' . $lastname,
                                    'messageSuffix' => '. Your message has been sent.'
                                ];
                            } else {
                                http_response_code(500);
                                $result = $this->contactError(
                                    'ERROR 009 // DELIVERY FAILED',
                                    'Message could not be sent',
                                    'Please try again later or contact the cinema directly.'
                                );
                            }
                        }
                    }
                }
            }
        }

        require __DIR__ . '/../views/contactResult.php';
    }

    // Reads and trims one submitted POST string field.
    private function postString($field) {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    // Validates contact fields and returns a structured error when one fails.
    private function validateContact($firstname, $lastname, $email, $subject, $message) {
        $regexpName = '/^[A-Za-z ,.-]+$/';
        $regexMessage = '/(?:.*[A-Za-z]){2}/';

        if ($firstname === '' || $lastname === '' || $email === ''
            || $subject === '' || $message === '') {
            http_response_code(422);
            return $this->contactError(
                'ERROR 005 // DATA MISSING',
                'Empty field',
                'Please fill in every field before sending your message.'
            );
        }
        if (mb_strlen($firstname) > 80 || !preg_match($regexpName, $firstname)) {
            http_response_code(422);
            return $this->contactError(
                'ERROR 002 // IDENTITY REJECTED',
                'First name is not valid',
                'Please enter a first name using letters and common punctuation.'
            );
        }
        if (mb_strlen($lastname) > 80 || !preg_match($regexpName, $lastname)) {
            http_response_code(422);
            return $this->contactError(
                'ERROR 003 // IDENTITY REJECTED',
                'Last name is not valid',
                'Please enter a last name using letters and common punctuation.'
            );
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            http_response_code(422);
            return $this->contactError(
                'ERROR 001 // INPUT REJECTED',
                'Email address is not valid',
                'Please enter a valid email address.'
            );
        }
        if (mb_strlen($subject) > 150 || preg_match('/[\r\n\x00-\x1F\x7F]/', $subject)) {
            http_response_code(422);
            return $this->contactError(
                'ERROR 010 // INPUT REJECTED',
                'Subject is not valid',
                'Please use a subject of no more than 150 characters.'
            );
        }
        if (mb_strlen($message) > 5000 || !preg_match($regexMessage, $message)) {
            http_response_code(422);
            return $this->contactError(
                'ERROR 004 // SIGNAL TOO WEAK',
                'Message is not valid',
                'Please enter a message containing at least two letters and no more than 5000 characters.'
            );
        }

        return null;
    }

    // Builds a standardized contact submission error result.
    private function contactError($code, $title, $message) {
        return [
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'name' => null,
            'messageSuffix' => null
        ];
    }
}