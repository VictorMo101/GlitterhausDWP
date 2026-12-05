<?php
require_once __DIR__ . '/../helpers/ImageUploader.php';

class AdminController {
    private $admin;
    private $imageUploader;

    public function __construct($admin) {
        $this->admin = $admin;
        $this->imageUploader = new ImageUploader(dirname(__DIR__, 2));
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
            $contactInfoId = filter_input(INPUT_POST, 'contactInfoId', FILTER_VALIDATE_INT);
            $uploadedContactLogoPath = null;
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $displayOrder = filter_input(INPUT_POST, 'displayOrder', FILTER_VALIDATE_INT);
            $address = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';
            $phoneNumber = is_string($_POST['phoneNumber'] ?? null) ? trim($_POST['phoneNumber']) : '';
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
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
                } elseif ($action === 'contact_update') {
                    if ($address === '' || $phoneNumber === '' || $email === '') {
                        throw new InvalidArgumentException('Address, phone, and email are required.');
                    }
                    if (mb_strlen($address) > 255 || mb_strlen($phoneNumber) > 20
                        || mb_strlen($email) > 100) {
                        throw new InvalidArgumentException('Contact information exceeds a field length limit.');
                    }
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new InvalidArgumentException('Enter a valid email address.');
                    }
                    if (!$contactInfoId || $contactInfoId < 1) {
                        throw new InvalidArgumentException('A valid contact record is required.');
                    }
                    $existingContactInfo = $this->admin['about']->getContactInfo();
                    if (!$existingContactInfo
                        || (int) $existingContactInfo['contactInfoId'] !== $contactInfoId) {
                        throw new InvalidArgumentException('A valid contact record is required.');
                    }

                    $uploadedContactLogoPath = $this->imageUploader->store('logoFile', 'contact-info');
                    $logoKey = $uploadedContactLogoPath ?? $existingContactInfo['logoKey'];
                    if (mb_strlen($logoKey) > 255) {
                        throw new InvalidArgumentException('The logo path exceeds its maximum length.');
                    }
                    $this->admin['about']->updateContactInfo(
                        $contactInfoId,
                        $address,
                        $phoneNumber,
                        $email,
                        $logoKey
                    );
                    $uploadedContactLogoPath = null;
                    if ($logoKey !== $existingContactInfo['logoKey']) {
                        $this->imageUploader->delete($existingContactInfo['logoKey']);
                    }
                    $_SESSION['admin_about_message'] = 'Contact information updated successfully.';
                } elseif ($action === 'opening_hours_update') {
                    $submittedHours = $_POST['openingHours'] ?? null;
                    if (!is_array($submittedHours) || $submittedHours === []) {
                        throw new InvalidArgumentException('Submit opening and closing times.');
                    }

                    $updates = [];
                    foreach ($submittedHours as $submittedId => $times) {
                        $openingHoursId = filter_var((string) $submittedId, FILTER_VALIDATE_INT);
                        if ($openingHoursId === false || $openingHoursId < 1
                            || !is_array($times)
                            || !is_string($times['openTime'] ?? null)
                            || !is_string($times['closeTime'] ?? null)) {
                            throw new InvalidArgumentException('Submit valid opening-hours records.');
                        }

                        $openTimeInput = trim($times['openTime']);
                        $closeTimeInput = trim($times['closeTime']);
                        if (($openTimeInput === '') !== ($closeTimeInput === '')) {
                            throw new InvalidArgumentException('Enter both opening and closing times, or leave both blank for closed.');
                        }
                        if ($openTimeInput !== ''
                            && (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $openTimeInput)
                                || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $closeTimeInput))) {
                            throw new InvalidArgumentException('Enter valid opening and closing times.');
                        }

                        $updates[] = [
                            'openingHoursId' => $openingHoursId,
                            'openTime' => $openTimeInput === '' ? null : $openTimeInput,
                            'closeTime' => $closeTimeInput === '' ? null : $closeTimeInput
                        ];
                    }

                    foreach ($updates as $update) {
                        $this->admin['about']->updateOpeningHours(
                            $update['openingHoursId'],
                            $update['openTime'],
                            $update['closeTime']
                        );
                    }
                    $_SESSION['admin_about_message'] = 'Opening hours updated successfully.';
                } else {
                    throw new InvalidArgumentException('Unknown action.');
                }
            } catch (InvalidArgumentException | RuntimeException $exception) {
                if ($uploadedContactLogoPath !== null) {
                    $this->imageUploader->delete($uploadedContactLogoPath);
                }

                if ($exception instanceof RuntimeException && !($exception instanceof PDOException)) {
                    error_log('Contact logo upload failed: ' . $exception->getMessage());
                }
                $_SESSION['admin_about_message'] = $exception instanceof PDOException
                    ? ($exception->getCode() === '23000'
                        ? 'A record already exists for that day.'
                        : 'The requested information could not be saved. Please try again.')
                    : ($exception instanceof RuntimeException
                        ? 'The logo image could not be uploaded. Please try again.'
                        : $exception->getMessage());
            }

            redirect_to('index.php?page=adminAbout');
        }

        $sections = $this->admin['about']->getSections();
        $contactInfo = $this->admin['about']->getContactInfo();
        $openingHours = $this->admin['about']->getOpeningHours();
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
                    $this->imageUploader->delete($article['newsImage']);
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
                    $uploadedImagePath = $this->imageUploader->store('newsImageFile', 'news');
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
                            $this->imageUploader->delete($existingArticle['newsImage']);
                        }
                        $_SESSION['admin_news_message'] = 'News article updated successfully.';
                    }
                } else {
                    throw new InvalidArgumentException('Unknown action.');
                }
            } catch (InvalidArgumentException | PDOException | RuntimeException $exception) {
                if ($uploadedImagePath !== null) {
                    $this->imageUploader->delete($uploadedImagePath);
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

}