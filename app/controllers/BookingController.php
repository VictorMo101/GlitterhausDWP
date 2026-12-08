<?php

class BookingController {
    private $booking;

    public function __construct($booking) {
        $this->booking = $booking;
    }

    public function index() {
        if (!logged_in()) {
            redirect_to('index.php?page=login');
        }

        $bookings = $this->booking->getForUser($_SESSION['user_id']);
        require __DIR__ . '/../views/bookings.php';
    }

    public function invoice() {
        if (!logged_in()) {
            redirect_to('index.php?page=login');
        }

        $bookingId = filter_input(INPUT_GET, 'bookingId', FILTER_VALIDATE_INT);
        $invoiceData = $bookingId
            ? $this->booking->getInvoiceForUser($bookingId, $_SESSION['user_id'])
            : false;

        if (!$invoiceData) {
            http_response_code(404);
            require __DIR__ . '/../views/404.php';
            exit;
        }
        if (empty($invoiceData['seats'])) {
            error_log('Invoice requested for booking without booked seats: ' . (int) $bookingId);
            http_response_code(500);
            exit('This invoice is currently unavailable.');
        }

        $booking = $invoiceData['booking'];
        if (trim((string) $booking['cinemaAddress']) === '') {
            error_log('Invoice requested while cinema address is not configured.');
            http_response_code(500);
            exit('This invoice is currently unavailable.');
        }

        $companyName = 'Glitterhaus Cinema';
        $issueDate = new DateTimeImmutable($booking['createdAt']);
        $totalCents = (int) round((float) $booking['totalPrice'] * 100);
        $vatCents = (int) round($totalCents * 25 / 125);
        $netCents = $totalCents - $vatCents;
        $seatNames = [];
        $priceGroups = [];

        foreach ($invoiceData['seats'] as $seat) {
            $seatNames[] = $seat['rowLabel'] . $seat['seatNumber'];
            $unitPriceCents = (int) round((float) $seat['priceAtBooking'] * 100);
            if (!isset($priceGroups[$unitPriceCents])) {
                $priceGroups[$unitPriceCents] = 0;
            }
            $priceGroups[$unitPriceCents]++;
        }

        $pdfOptions = new \Dompdf\Options();
        $pdfOptions->setIsRemoteEnabled(false);
        $pdfOptions->setIsPhpEnabled(false);
        $pdf = new \Dompdf\Dompdf($pdfOptions);
        $pdf->setPaper('A4');
        ob_start();
        require __DIR__ . '/../views/invoicePdf.php';
        $invoiceHtml = ob_get_clean();
        $pdf->loadHtml($invoiceHtml, 'UTF-8');
        $pdf->render();
        $pdf->stream('invoice-' . (int) $booking['bookingId'] . '.pdf', ['Attachment' => true]);
        exit;
    }

    public function movieBooking() {
        if (!logged_in()) {
            redirect_to('index.php?page=login');
        }

        $screeningId = filter_input(INPUT_GET, 'screeningId', FILTER_VALIDATE_INT);
        $bookingError = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $screeningId = filter_input(INPUT_POST, 'screeningId', FILTER_VALIDATE_INT);
            $selectedSeats = isset($_POST['seatIds']) && is_array($_POST['seatIds'])
                ? $_POST['seatIds']
                : [];

            try {
                $this->booking->create($_SESSION['user_id'], $screeningId, $selectedSeats);
                redirect_to('index.php?page=bookings');
            } catch (InvalidArgumentException $exception) {
                $bookingError = $exception->getMessage();
            } catch (PDOException $exception) {
                $bookingError = 'The booking could not be completed. Please try again.';
            }
        }

        $seats = $screeningId ? $this->booking->getScreeningSeats($screeningId) : [];

        if (empty($seats)) {
            http_response_code(404);
            require __DIR__ . '/../views/404.php';
            exit;
        }

        $screening = $seats[0];
        require __DIR__ . '/../views/movieBooking.php';
    }
}
