<?php
require_once 'database.php';

echo "Testing email functionality...\n";

// Test data
$destinataire = 'test@example.com'; // Replace with a real email for testing
$nom = 'Test User';
$sujet = 'Test Email';
$message = '<p>This is a test email to verify SMTP configuration.</p>';

$result = envoyerEmail($destinataire, $nom, $sujet, $message);

if ($result) {
    echo "Email sent successfully!\n";
} else {
    echo "Failed to send email.\n";
}
?>
