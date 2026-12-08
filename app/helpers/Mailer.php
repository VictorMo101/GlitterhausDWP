<?php
class Mailer {
    private $mymail = "greytalon@vicmortensen.dk";

    public function send($subject, $body, $email) {
        mail($this->mymail, $subject, $body, "From: $email\n");
    }
}