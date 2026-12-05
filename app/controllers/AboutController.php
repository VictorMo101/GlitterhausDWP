<?php

class AboutController {
    private $about;

    public function __construct($about) {
        $this->about = $about;
    }

    public function about() {
        $sections = $this->about->getSections();
        $contactInfo = $this->about->getContactInfo();
        $openingHours = $this->about->getOpeningHours();
        require_once __DIR__ . "/../views/about.php";
    }
}