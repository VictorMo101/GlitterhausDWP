<?php
require_once __DIR__ . '/BaseAdminController.php';

class AdminAboutController extends BaseAdminController {
    private $about;
    private $companyInfo;
    private $openingHours;

    // Stores the about, company-info, and opening-hours models.
    public function __construct($about, $companyInfo, $openingHours) {
        $this->about = $about;
        $this->companyInfo = $companyInfo;
        $this->openingHours = $openingHours;
    }

    // Handles about-section Create, Update, and Delete actions, then renders admin content.
    public function adminAbout() {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireValidCsrf();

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
                    $this->about->createSection($title, $content, $displayOrder);
                    $this->flash('admin_about_message', 'Section added successfully.');
                } elseif ($action === 'update') {
                    if (!$aboutId || $title === '' || $content === '' || $displayOrder === false || $displayOrder === null) {
                        throw new InvalidArgumentException('A valid section, title, content, and display order are required.');
                    }
                    $this->about->updateSection($aboutId, $title, $content, $displayOrder);
                    $this->flash('admin_about_message', 'Section updated successfully.');
                } elseif ($action === 'delete') {
                    if (!$aboutId) {
                        throw new InvalidArgumentException('A valid section is required.');
                    }
                    $this->about->deleteSection($aboutId);
                    $this->flash('admin_about_message', 'Section deleted successfully.');
                } else {
                    throw new InvalidArgumentException('Unknown action.');
                }
            } catch (InvalidArgumentException | RuntimeException $exception) {
                if ($exception instanceof RuntimeException && !($exception instanceof PDOException)) {
                    error_log('Contact logo upload failed: ' . $exception->getMessage());
                }
                $this->flash(
                    'admin_about_message',
                    $exception instanceof PDOException
                        ? ($exception->getCode() === '23000'
                            ? 'A record already exists for that day.'
                            : 'The requested information could not be saved. Please try again.')
                        : ($exception instanceof RuntimeException
                            ? 'The logo image could not be uploaded. Please try again.'
                            : $exception->getMessage())
                );
            }

            redirect_to('index.php?page=adminAbout');
        }

        $sections = $this->about->getSections();
        $companyInfo = $this->companyInfo->getCompanyInfo();
        $openingHours = $this->openingHours->getOpeningHours();
        $adminAboutMessages = [];
        foreach (['admin_about_message', 'admin_company_info_message', 'admin_opening_hours_message'] as $flashKey) {
            $message = $this->pullFlash($flashKey);
            if ($message !== null) {
                $adminAboutMessages[] = $message;
            }
        }

        require_once __DIR__ . '/../../views/admin/adminAbout.php';
    }
}
