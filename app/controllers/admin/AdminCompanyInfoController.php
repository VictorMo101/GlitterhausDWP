<?php
require_once __DIR__ . '/BaseAdminController.php';
require_once __DIR__ . '/../../helpers/ImageUploader.php';

class AdminCompanyInfoController extends BaseAdminController {
    private $companyInfo;
    private $imageUploader;

    // Stores the company-info model and image uploader dependencies.
    public function __construct($companyInfo) {
        $this->companyInfo = $companyInfo;
        $this->imageUploader = new ImageUploader(dirname(__DIR__, 3));
    }

    // Updates company contact details and optionally replaces the logo (Update).
    public function update() {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('index.php?page=adminAbout');
        }

        $this->requireValidCsrf();

        $companyInfoId = filter_input(INPUT_POST, 'companyInfoId', FILTER_VALIDATE_INT);
        $address = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';
        $phoneNumber = is_string($_POST['phoneNumber'] ?? null) ? trim($_POST['phoneNumber']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $uploadedContactLogoPath = null;

        try {
            if (($_POST['action'] ?? '') !== 'contact_update') {
                throw new InvalidArgumentException('Unknown action.');
            }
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
            if (!$companyInfoId || $companyInfoId < 1) {
                throw new InvalidArgumentException('A valid contact record is required.');
            }
            $existingCompanyInfo = $this->companyInfo->getCompanyInfo();
            if (!$existingCompanyInfo
                || (int) $existingCompanyInfo['companyInfoId'] !== $companyInfoId) {
                throw new InvalidArgumentException('A valid contact record is required.');
            }

            $uploadedContactLogoPath = $this->imageUploader->store('logoFile', 'contact-info');
            $logoKey = $uploadedContactLogoPath ?? $existingCompanyInfo['logoKey'];
            if (mb_strlen($logoKey) > 255) {
                throw new InvalidArgumentException('The logo path exceeds its maximum length.');
            }
            $this->companyInfo->update(
                $companyInfoId,
                $address,
                $phoneNumber,
                $email,
                $logoKey
            );
            $uploadedContactLogoPath = null;
            if ($logoKey !== $existingCompanyInfo['logoKey']) {
                $this->imageUploader->delete($existingCompanyInfo['logoKey']);
            }
            $this->flash('admin_company_info_message', 'Contact information updated successfully.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if ($uploadedContactLogoPath !== null) {
                $this->imageUploader->delete($uploadedContactLogoPath);
            }

            if ($exception instanceof RuntimeException && !($exception instanceof PDOException)) {
                error_log('Contact logo upload failed: ' . $exception->getMessage());
            }
            $this->flash(
                'admin_company_info_message',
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
}
