<?php
require_once __DIR__ . '/BaseAdminController.php';
require_once __DIR__ . '/../../helpers/ImageUploader.php';

class AdminMovieController extends BaseAdminController {
    private $movie;
    private $imageUploader;

        public function __construct($movie) {
        $this->movie = $movie;
        $this->imageUploader = new ImageUploader(dirname(__DIR__, 3));
    }

    public function adminMovie() {
        $this->requireAdmin();

        require __DIR__ . '/../../views/admin/adminMovie.php';
    }
}
