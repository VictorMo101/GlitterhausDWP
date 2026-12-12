<?php
require_once __DIR__ . '/BaseAdminController.php';

class AdminOpeningHoursController extends BaseAdminController {
    private $openingHours;

    // Stores the opening-hours model used for updates.
    public function __construct($openingHours) {
        $this->openingHours = $openingHours;
    }

    // Validates submitted times and updates each opening-hours row (Update).
    public function update() {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect_to('index.php?page=adminAbout');
        }

        $this->requireValidCsrf();

        try {
            if (($_POST['action'] ?? '') !== 'opening_hours_update') {
                throw new InvalidArgumentException('Unknown action.');
            }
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
                $this->openingHours->update(
                    $update['openingHoursId'],
                    $update['openTime'],
                    $update['closeTime']
                );
            }
            $this->flash('admin_opening_hours_message', 'Opening hours updated successfully.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            if ($exception instanceof RuntimeException && !($exception instanceof PDOException)) {
                error_log('Contact logo upload failed: ' . $exception->getMessage());
            }
            $this->flash(
                'admin_opening_hours_message',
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
