<?php
class ImageUploader {
    private $projectRoot;

    // Stores the project root used to validate and write uploaded files.
    public function __construct($projectRoot) {
        $this->projectRoot = $projectRoot;
    }

    // Validates and creates an uploaded image file; no database record is created.
    public function store($fieldName, $feature) {
        if (!is_string($feature) || !preg_match('/^[a-z0-9][a-z0-9-]*$/D', $feature)) {
            throw new InvalidArgumentException('Invalid image upload feature.');
        }
        if (!isset($_FILES[$fieldName])) {
            return null;
        }

        $upload = $_FILES[$fieldName];
        if (!is_array($upload)
            || !isset($upload['error'], $upload['tmp_name'], $upload['size'])
            || !is_int($upload['error'])
            || !is_string($upload['tmp_name'])
            || !is_int($upload['size'])) {
            throw new InvalidArgumentException('The uploaded image is invalid.');
        }

        if ($upload['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($upload['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The image upload failed. Please choose another file.');
        }

        $maxFileSize = 5 * 1024 * 1024;
        if ($upload['size'] <= 0 || $upload['size'] > $maxFileSize) {
            throw new InvalidArgumentException('Images must be no larger than 5 MB.');
        }
        if (!is_uploaded_file($upload['tmp_name'])) {
            throw new InvalidArgumentException('The uploaded image is invalid.');
        }

        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($fileInfo === false) {
            throw new RuntimeException('Unable to initialize image type validation.');
        }
        $mimeType = finfo_file($fileInfo, $upload['tmp_name']);
        finfo_close($fileInfo);

        $extensionsByMimeType = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp'
        ];
        $imageInfo = getimagesize($upload['tmp_name']);
        if ($imageInfo === false
            || !isset($extensionsByMimeType[$mimeType])
            || $imageInfo['mime'] !== $mimeType) {
            throw new InvalidArgumentException('Upload a valid JPEG, PNG, GIF, or WebP image.');
        }

        $relativeDirectory = 'assets/uploads/' . $feature;
        $uploadDirectory = $this->projectRoot . DIRECTORY_SEPARATOR
            . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $feature;
        if (!is_dir($uploadDirectory)
            && !mkdir($uploadDirectory, 0755, true)
            && !is_dir($uploadDirectory)) {
            throw new RuntimeException('Unable to create the image upload directory.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $extensionsByMimeType[$mimeType];
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($upload['tmp_name'], $destination)) {
            throw new RuntimeException('Unable to store the uploaded image.');
        }

        return $relativeDirectory . '/' . $fileName;
    }

    // Deletes an uploaded image file (filesystem Delete), not a database record.
    public function delete($imagePath) {
        if (!is_string($imagePath)
            || !preg_match('#^assets/uploads/[a-z0-9][a-z0-9-]*/[a-f0-9]{32}\.(jpg|png|gif|webp)$#', $imagePath)) {
            return;
        }

        $filePath = $this->projectRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
        if (is_file($filePath) && !unlink($filePath)) {
            error_log('Unable to remove uploaded image: ' . $filePath);
        }
    }
}
