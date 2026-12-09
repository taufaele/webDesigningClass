<?php
declare(strict_types=1);

const APPOINTMENT_RECIPIENT = 'elenoa.pomee@gmail.com';

function renderResponse(int $statusCode, string $title, string $message): void
{
    http_response_code($statusCode);
    header('Content-Type: text/html; charset=UTF-8');

    $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $safeTitle . ' | Taufa Auto Care</title>
    <link rel="stylesheet" href="home.css">
</head>
<body>
    <div class="wrapper">
        <header><h1>Taufa Auto Care</h1></header>
        <main>
            <section class="appointment-result">
                <h2>' . $safeTitle . '</h2>
                <p>' . $safeMessage . '</p>
                <a href="contact.html">Return to Contact</a>
            </section>
        </main>
        <footer class="site-footer">
            <p>Elenoa Pomee | CS140 | 2026</p>
        </footer>
    </div>
</body>
</html>';
}

function readPostField(string $name): ?string
{
    if (!isset($_POST[$name]) || !is_string($_POST[$name])) {
        return null;
    }

    return trim($_POST[$name]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    renderResponse(405, 'Method Not Allowed', 'Please submit the appointment form from the Contact page.');
    exit;
}

$name = readPostField('customer_name');
$phone = readPostField('customer_phone');
$dateTimeValue = readPostField('preferred_datetime');
$service = readPostField('service_needed');

$services = [
    'Tire Change',
    'Oil Change',
    'Brake Service',
    'Battery Replacement',
    'Car Wash',
    'Engine Diagnostics',
    'Other',
];

$dateTime = $dateTimeValue === null
    ? false
    : DateTime::createFromFormat('!Y-m-d\TH:i', $dateTimeValue);
$dateErrors = DateTime::getLastErrors();
$validDateTime = $dateTime !== false
    && $dateTime->format('Y-m-d\TH:i') === $dateTimeValue
    && ($dateErrors === false
        || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0));

if (
    $name === null
    || $name === ''
    || strlen($name) > 200
    || preg_match('/[\r\n]/', $name)
    || $phone === null
    || !preg_match('/^[0-9+(). -]{7,24}$/', $phone)
    || !$validDateTime
    || $service === null
    || !in_array($service, $services, true)
) {
    renderResponse(400, 'Check Your Request', 'Please provide a valid name, phone number, date and time, and service.');
    exit;
}

$subject = 'Taufa Auto Care appointment request';
$body = implode("\r\n", [
    'Name: ' . $name,
    'Phone: ' . $phone,
    'Preferred date and time: ' . $dateTime->format('Y-m-d H:i'),
    'Service needed: ' . $service,
]);
$headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";

if (!mail(APPOINTMENT_RECIPIENT, $subject, $body, $headers)) {
    renderResponse(500, 'Request Not Sent', 'We could not send your request right now. Please contact us by phone at (676) 888-4857.');
    exit;
}

renderResponse(200, 'Request Received', 'Your appointment request was forwarded to Taufa Auto Care. We will contact you to confirm.');
