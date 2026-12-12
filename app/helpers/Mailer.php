<?php
class Mailer {
    private $mymail = "greytalon@vicmortensen.dk";

    // Sends an email message through PHP mail().
    public function send($subject, $body, $email) {
        return mail($this->mymail, $subject, $body, "From: $email\n");
    }
}