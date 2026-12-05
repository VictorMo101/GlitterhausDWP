<?php

class AboutController {
    private $about;
    private $contactInfo;
    private $openingHours;

    public function __construct($about) {
        $this->about = $about;
        $this->contactInfo = $about->getContactInfo();
        $this->openingHours = $about->getOpeningHours();
        $GLOBALS['footerContactInfo'] = $this->contactInfo;
        $GLOBALS['footerOpeningHours'] = $this->openingHours;
    }

    public function about() {
        $sections = $this->about->getSections();
        $contactInfo = $this->contactInfo;
        $openingHours = $this->openingHours;
        require_once __DIR__ . "/../views/about.php";
    }
}