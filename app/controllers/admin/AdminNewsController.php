<?php
require_once __DIR__ . '/BaseAdminController.php';
require_once __DIR__ . '/../../helpers/ImageUploader.php';

class AdminNewsController extends BaseAdminController {
    private $news;
    private $imageUploader;

    // Stores the news model and image uploader dependencies.
    public function __construct($news) {
        $this->news = $news;
        $this->imageUploader = new ImageUploader(dirname(__DIR__, 3));
    }

    // Handles news article Create, Update, and Delete actions, including images.
    public function adminNews() {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireValidCsrf();

            $action = $_POST['action'] ?? '';
            $newsId = filter_input(INPUT_POST, 'newsId', FILTER_VALIDATE_INT);
            $uploadedImagePath = null;

            try {
                if ($action === 'delete') {
                    $article = $newsId ? $this->news->getNewsById($newsId) : false;
                    if (!$article) {
                        throw new InvalidArgumentException('A valid news article is required.');
                    }

                    $this->news->deleteArticle($newsId);
                    $this->imageUploader->delete($article['newsImage']);
                    $this->flash('admin_news_message', 'News article deleted successfully.');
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
                        $existingArticle = $newsId ? $this->news->getNewsById($newsId) : false;
                        if (!$existingArticle) {
                            throw new InvalidArgumentException('A valid news article is required.');
                        }
                    }

                    $removeImage = ($_POST['removeNewsImage'] ?? '') === '1';
                    $uploadedImagePath = $this->imageUploader->store('newsImageFile', 'news');
                    $image = $uploadedImagePath
                        ?? ($removeImage ? null : ($existingArticle['newsImage'] ?? null));

                    if ($action === 'create') {
                        $this->news->createArticle($title, $content, $author, $image);
                        $uploadedImagePath = null;
                        $this->flash('admin_news_message', 'News article added successfully.');
                    } else {
                        $this->news->updateArticle($newsId, $title, $content, $author, $image);
                        $uploadedImagePath = null;
                        if ($existingArticle['newsImage'] !== $image) {
                            $this->imageUploader->delete($existingArticle['newsImage']);
                        }
                        $this->flash('admin_news_message', 'News article updated successfully.');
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
                $this->flash(
                    'admin_news_message',
                    $exception instanceof PDOException
                        ? 'The news article could not be processed. Please try again.'
                        : ($exception instanceof RuntimeException
                            ? 'The image could not be uploaded. Please try again.'
                            : $exception->getMessage())
                );
            }

            redirect_to('index.php?page=adminNews');
        }

        $articles = $this->news->getNews();
        $adminNewsMessage = $this->pullFlash('admin_news_message');
        require_once __DIR__ . '/../../views/admin/adminNews.php';
    }
}
