<?php
$formatMoney = static function ($cents) {
    return number_format($cents / 100, 2, '.', ',') . ' DKK';
};
$screeningDate = new DateTimeImmutable($booking['startsAt']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 42px 46px;
        }

        body {
            color: #24201d;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.5;
        }

        .topline {
            height: 5px;
            margin-bottom: 28px;
            background: #e8a45c;
        }

        .header {
            width: 100%;
            margin-bottom: 30px;
        }

        .header td {
            vertical-align: top;
        }

        h1 {
            margin: 0;
            color: #211e1d;
            font-size: 30px;
        }

        .muted,
        .label {
            color: #716a64;
        }

        .label {
            margin-bottom: 5px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .invoice-meta {
            text-align: right;
        }

        .invoice-meta strong {
            color: #b86f2d;
        }

        .parties {
            width: 100%;
            margin-bottom: 27px;
            border-collapse: separate;
            border-spacing: 10px 0;
        }

        .parties td {
            width: 50%;
            padding: 14px;
            border: 1px solid #e6dfd8;
            background: #faf8f5;
            vertical-align: top;
        }

        .parties td:first-child {
            border-left: 3px solid #e8a45c;
        }

        .parties p {
            margin: 0;
        }

        h2 {
            margin: 0 0 12px;
            color: #211e1d;
            font-size: 15px;
        }

        .booking-table,
        .price-table {
            width: 100%;
            border-collapse: collapse;
        }

        .booking-table th,
        .price-table th {
            padding: 9px 10px;
            background: #211e1d;
            color: #f7f3ed;
            font-size: 9px;
            letter-spacing: 0.6px;
            text-align: left;
            text-transform: uppercase;
        }

        .booking-table td,
        .price-table td {
            padding: 10px;
            border-bottom: 1px solid #e6dfd8;
            vertical-align: top;
        }

        .price-table {
            margin-top: 20px;
        }

        .number {
            text-align: right !important;
            white-space: nowrap;
        }

        .totals {
            width: 54%;
            margin: 18px 0 0 auto;
            border-collapse: collapse;
        }

        .totals td {
            padding: 5px 8px;
            text-align: right;
        }

        .totals .total td {
            padding-top: 10px;
            border-top: 2px solid #e8a45c;
            color: #211e1d;
            font-size: 14px;
            font-weight: bold;
        }

        .vat-note {
            color: #716a64;
            font-size: 9px;
            text-align: right;
        }

        .footer {
            position: fixed;
            right: 0;
            bottom: -18px;
            left: 0;
            padding-top: 8px;
            border-top: 1px solid #e6dfd8;
            color: #716a64;
            font-size: 9px;
        }
    </style>
</head>
<body>
    <div class="topline"></div>
    <table class="header">
        <tr>
            <td>
                <h1>Invoice</h1>
                <strong><?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></strong>
            </td>
            <td class="invoice-meta">
                <div class="label">Invoice number</div>
                <strong>GH-<?= htmlspecialchars(str_pad((string) $booking['bookingId'], 8, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></strong>
                <div class="label" style="margin-top: 10px;">Issue date</div>
                <?= htmlspecialchars($issueDate->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td>
                <p class="label">Cinema</p>
                <p><strong><?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></strong></p>
                <p><?= nl2br(htmlspecialchars($booking['cinemaAddress'], ENT_QUOTES, 'UTF-8')) ?></p>
            </td>
            <td>
                <p class="label">Customer</p>
                <p><strong><?= htmlspecialchars($booking['customerName'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                <p><?= htmlspecialchars($booking['customerEmail'], ENT_QUOTES, 'UTF-8') ?></p>
            </td>
        </tr>
    </table>

    <h2>Booking details</h2>
    <table class="booking-table">
        <thead>
            <tr>
                <th>Booking number</th>
                <th>Movie</th>
                <th>Date and time</th>
                <th>Auditorium</th>
                <th>Seats</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>#<?= htmlspecialchars($booking['bookingId'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($booking['title'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($screeningDate->format('F j, Y'), ENT_QUOTES, 'UTF-8') ?><br><?= htmlspecialchars($screeningDate->format('H:i'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($booking['auditoriumName'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars(implode(', ', $seatNames), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </tbody>
    </table>

    <table class="price-table">
        <thead>
            <tr>
                <th>Description</th>
                <th class="number">Quantity</th>
                <th class="number">Unit price</th>
                <th class="number">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($priceGroups as $unitPriceCents => $quantity): ?>
                <tr>
                    <td>Movie tickets</td>
                    <td class="number"><?= (int) $quantity ?></td>
                    <td class="number"><?= htmlspecialchars($formatMoney($unitPriceCents), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="number"><?= htmlspecialchars($formatMoney($unitPriceCents * $quantity), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal (excluding VAT)</td>
            <td><?= htmlspecialchars($formatMoney($netCents), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr>
            <td>VAT (25%, included)</td>
            <td><?= htmlspecialchars($formatMoney($vatCents), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
        <tr class="total">
            <td>Total</td>
            <td><?= htmlspecialchars($formatMoney($totalCents), ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    </table>
    <p class="vat-note">VAT is included in the total price shown.</p>

    <div class="footer"><?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?> · Invoice GH-<?= htmlspecialchars(str_pad((string) $booking['bookingId'], 8, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></div>
</body>
</html>
