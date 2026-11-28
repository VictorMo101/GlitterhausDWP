<?php
class AdminController {
    private $admin;

    public function __construct($admin) {
        $this->admin = $admin;
    }

    public function admin() {
        if (!is_admin()) {
            redirect_to('index.php?page=home');
        }

        require_once __DIR__ . "/../views/admin/adminDashboard.php";
    }

    public function adminAbout() {
        if (!is_admin()) {
            redirect_to('index.php?page=home');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!csrf_validate($token)) {
                http_response_code(403);
                exit('Invalid form submission.');
            }

            $action = $_POST['action'] ?? '';
            $aboutId = filter_input(INPUT_POST, 'aboutId', FILTER_VALIDATE_INT);
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $displayOrder = filter_input(INPUT_POST, 'displayOrder', FILTER_VALIDATE_INT);

            try {
                if ($action === 'create') {
                    if ($title === '' || $content === '' || $displayOrder === false || $displayOrder === null) {
                        throw new InvalidArgumentException('Title, content, and display order are required.');
                    }
                    $this->admin['about']->createSection($title, $content, $displayOrder);
                    $_SESSION['admin_about_message'] = 'Section added successfully.';
                } elseif ($action === 'update') {
                    if (!$aboutId || $title === '' || $content === '' || $displayOrder === false || $displayOrder === null) {
                        throw new InvalidArgumentException('A valid section, title, content, and display order are required.');
                    }
                    $this->admin['about']->updateSection($aboutId, $title, $content, $displayOrder);
                    $_SESSION['admin_about_message'] = 'Section updated successfully.';
                } elseif ($action === 'delete') {
                    if (!$aboutId) {
                        throw new InvalidArgumentException('A valid section is required.');
                    }
                    $this->admin['about']->deleteSection($aboutId);
                    $_SESSION['admin_about_message'] = 'Section deleted successfully.';
                } else {
                    throw new InvalidArgumentException('Unknown action.');
                }
            } catch (InvalidArgumentException | PDOException $exception) {
                $_SESSION['admin_about_message'] = $exception instanceof PDOException
                    ? 'The section could not be saved. Please try again.'
                    : $exception->getMessage();
            }

            redirect_to('index.php?page=adminAbout');
        }

        $sections = $this->admin['about']->getSections();
        $adminAboutMessage = $_SESSION['admin_about_message'] ?? null;
        unset($_SESSION['admin_about_message']);
        require_once __DIR__ . "/../views/admin/adminAbout.php";
    }

    public function adminNews() {
        if (!is_admin()) {
            redirect_to('index.php?page=home');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!csrf_validate($token)) {
                http_response_code(403);
                exit('Invalid form submission.');
            }

            $action = $_POST['action'] ?? '';
            $newsId = filter_input(INPUT_POST, 'newsId', FILTER_VALIDATE_INT);
            $uploadedImagePath = null;

            try {
                if ($action === 'delete') {
                    $article = $newsId ? $this->admin['news']->getNewsById($newsId) : false;
                    if (!$article) {
                        throw new InvalidArgumentException('A valid news article is required.');
                    }

                    $this->admin['news']->deleteArticle($newsId);
                    $this->deleteUploadedNewsImage($article['newsImage']);
                    $_SESSION['admin_news_message'] = 'News article deleted successfully.';
                } elseif ($action === 'create' || $action === 'update') {
                    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
                    $content = is_string($_POST['content'] ?? null) ? trim($_POST['content']) : '';
                    $author = is_string($_POST['newsAuthor'] ?? null) ? trim($_POST['newsAuthor']) : '';

                    if ($title === '' || $content === '' || $author === '') {
                        throw new InvalidArgumentException('Title, content, and author are required.');
                    }
                    if (mb_strlen($title) > 150 || mb_strlen($author) > 100) {
                        throw new InvalidArgumentException('Title or author exceeds its maximum length.');
                    }

                    $existingArticle = false;
                    if ($action === 'update') {
                        $existingArticle = $newsId ? $this->admin['news']->getNewsById($newsId) : false;
                        if (!$existingArticle) {
                            throw new InvalidArgumentException('A valid news article is required.');
                        }
                    }

                    $removeImage = ($_POST['removeNewsImage'] ?? '') === '1';
                    $uploadedImagePath = $this->storeNewsImage('newsImageFile');
                    $image = $uploadedImagePath
                        ?? ($removeImage ? null : ($existingArticle['newsImage'] ?? null));

                    if ($action === 'create') {
                        $this->admin['news']->createArticle($title, $content, $author, $image);
                        $uploadedImagePath = null;
                        $_SESSION['admin_news_message'] = 'News article added successfully.';
                    } else {
                        $this->admin['news']->updateArticle($newsId, $title, $content, $author, $image);
                        $uploadedImagePath = null;
                        if ($existingArticle['newsImage'] !== $image) {
                            $this->deleteUploadedNewsImage($existingArticle['newsImage']);
                        }
                        $_SESSION['admin_news_message'] = 'News article updated successfully.';
                    }
                } else {
                    throw new InvalidArgumentException('Unknown action.');
                }
            } catch (InvalidArgumentException | PDOException | RuntimeException $exception) {
                if ($uploadedImagePath !== null) {
                    $this->deleteUploadedNewsImage($uploadedImagePath);
                }

                if ($exception instanceof RuntimeException && !($exception instanceof PDOException)) {
                    error_log('News image upload failed: ' . $exception->getMessage());
                }
                $_SESSION['admin_news_message'] = $exception instanceof PDOException
                    ? 'The news article could not be processed. Please try again.'
                    : ($exception instanceof RuntimeException
                        ? 'The image could not be uploaded. Please try again.'
                        : $exception->getMessage());
            }

            redirect_to('index.php?page=adminNews');
        }

        $articles = $this->admin['news']->getNews();
        $adminNewsMessage = $_SESSION['admin_news_message'] ?? null;
        unset($_SESSION['admin_news_message']);
        require_once __DIR__ . "/../views/admin/adminNews.php";
    }

    private function storeNewsImage($fieldName) {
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

        $relativeDirectory = 'assets/uploads/news';
        $uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
            . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news';
        if (!is_dir($uploadDirectory)
            && !mkdir($uploadDirectory, 0755, true)
            && !is_dir($uploadDirectory)) {
            throw new RuntimeException('Unable to create the news image directory.');
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $extensionsByMimeType[$mimeType];
        $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($upload['tmp_name'], $destination)) {
            throw new RuntimeException('Unable to store the uploaded news image.');
        }

        return $relativeDirectory . '/' . $fileName;
    }

    private function deleteUploadedNewsImage($imagePath) {
        if (!is_string($imagePath)
            || !preg_match('#^assets/uploads/news/[a-f0-9]{32}\.(jpg|png|gif|webp)$#', $imagePath)) {
            return;
        }

        $filePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
        if (is_file($filePath) && !unlink($filePath)) {
            error_log('Unable to remove uploaded news image: ' . $filePath);
        }
    }
}