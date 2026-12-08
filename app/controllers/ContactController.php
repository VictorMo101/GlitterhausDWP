<?php
class ContactController {
    private $mailer;

    public function __construct($mailer) {
        $this->mailer = $mailer;
    }

    public function contact() {
        require __DIR__ . '/../views/contact.php';
    }

    public function send() {
        $firstname = $_POST['first'];
        $lastname = $_POST['last'];
        $email = $_POST['email'];
        $subject = $_POST['subject'];
        $message = $_POST['message'];
        $regexpName = "/^[A-Za-z ,.-]+$/";
        $regexMessage = "/(?:.*[A-Za-z]){2}/";

        if (empty($email) || empty($message) || empty($subject) || empty($firstname) || empty($lastname)) {
            $result = '<p class="kicker">ERROR 005 // DATA MISSING</p><h1>Empty field</h1><p class="message">The form is missing critical mission data. Return and fill every field.</p>';
        }
        elseif (!preg_match($regexpName, $_POST['first'])) {
            $result = '<p class="kicker">ERROR 002 // IDENTITY REJECTED</p><h1>First name illegal</h1><p class="message">Your first-name signal contains an unauthorised character.</p>';
        }
        elseif (!preg_match($regexpName, $_POST['last'])) {
            $result = '<p class="kicker">ERROR 003 // IDENTITY REJECTED</p><h1>Last name illegal</h1><p class="message">Your last-name signal contains an unauthorised character.</p>';
        }
        elseif (!preg_match($regexMessage, $_POST['message'])) {
            $result = '<p class="kicker">ERROR 004 // SIGNAL TOO WEAK</p><h1>Message too short</h1><p class="message">Transmit at least two letters. Tiny messages get vaporised.</p>';
        }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result = '<p class="kicker">ERROR 001 // INPUT REJECTED</p><h1>Email wrong</h1><p class="message">That email address did not survive the verification gate. Re-enter your coordinates and try again.</p>';
        }
        elseif ($_POST['submit']) {
            $body = "$message\n\nE-mail: $email";
            $this->mailer->send($subject, $body, $email);
            $result = '<p class="kicker">SUCCESS 200 // TRANSMISSION SENT</p><h1>Message sent</h1><p class="message">Thanks, <strong>' . htmlspecialchars($firstname . ' ' . $lastname, ENT_QUOTES, 'UTF-8') . '</strong>. Your transmission is now bouncing through the Deadlock.</p>';
        }

        require __DIR__ . '/../views/contactResult.php';
    }
}