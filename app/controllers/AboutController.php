<?php

class AboutController {
    private $about;
    private $companyInfo;
    private $openingHours;

    public function __construct($about) {
        $this->about = $about;
        $this->companyInfo = $about->getCompanyInfo();
        $this->openingHours = $about->getOpeningHours();
        $GLOBALS['footercompanyInfo'] = $this->companyInfo;
        $GLOBALS['footerOpeningHours'] = $this->openingHours;
    }

    public function about() {
        $sections = $this->about->getSections();
        $companyInfo = $this->companyInfo;
        $openingHours = $this->openingHours;
        require_once __DIR__ . "/../views/about.php";
    }
}