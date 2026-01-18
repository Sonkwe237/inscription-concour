<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'concours_etudiant');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration des emails
define('EMAIL_FROM', 'begadesjorel@gmail.com');
define('EMAIL_FROM_NAME', 'Concours National des Jeunes Talents');
define('EMAIL_SUBJECT_PREFIX', '[Concours Jeunes Talents] ');

// Connexion à la base de données
function getConnection() {
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        return $pdo;
    } catch (PDOException $e) {
        die('Erreur de connexion : ' . $e->getMessage());
    }
}

// Fonction pour envoyer des emails
function envoyerEmail($destinataire, $nom, $sujet, $message, $isHTML = true) {
    $mail = new PHPMailer(true);

    try {
        // Configuration du serveur SMTP
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USER;
        $mail->Password = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port = SMTP_PORT;

        // Destinataires
        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        $mail->addAddress($destinataire, $nom);
        $mail->addReplyTo(EMAIL_FROM, EMAIL_FROM_NAME);

        // Contenu
        $mail->isHTML($isHTML);
        $mail->Subject = EMAIL_SUBJECT_PREFIX . $sujet;

        if ($isHTML) {
            // Template HTML pour l'email
            $messageHTML = <<<HTML
            <!DOCTYPE html>
            <html lang='fr'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <title>$sujet</title>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(90deg, #2c3e50 0%, #4a6491 100%); color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
                    .content { background: #f9f9f9; padding: 20px; border: 1px solid #ddd; border-top: none; }
                    .footer { background: #eee; padding: 15px; text-align: center; font-size: 12px; color: #666; border-radius: 0 0 5px 5px; }
                    .btn { display: inline-block; background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 10px 0; }
                    .signature { margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd; }
                </style>
            </head>
            <body>
                <div class='header'>
                    <h2>Concours National des Jeunes Talents</h2>
                </div>
                <div class='content'>
                    <p>Bonjour $nom,</p>
                    $message
                    <div class='signature'>
                        <p>Cordialement,<br>
                        <strong>L'équipe du Concours National des Jeunes Talents</strong></p>
                        <p>Email: " . EMAIL_FROM . "<br>
                        Tél: 01 23 45 67 89</p>
                    </div>
                </div>
                <div class='footer'>
                    <p>Cet email vous a été envoyé car vous êtes inscrit au Concours National des Jeunes Talents.</p>
                    <p>© " . date('Y') . " Concours National des Jeunes Talents. Tous droits réservés.</p>
                </div>
            </body>
            </html>
HTML;

            $mail->Body = $messageHTML;
            $mail->AltBody = strip_tags($message); // Version texte brut
        } else {
            $mail->Body = $message;
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur d'envoi d'email: " . $mail->ErrorInfo);
        return false;
    }
}

// Envoyer un email de confirmation d'inscription
function envoyerEmailConfirmation($etudiant) {
    $sujet = "Confirmation de votre inscription";
    
    $message = "
    <p>Nous vous confirmons votre inscription au <strong>Concours National des Jeunes Talents 2024</strong>.</p>
    
    <h3>Récapitulatif de votre inscription :</h3>
    <ul>
        <li><strong>Nom :</strong> {$etudiant['prenom']} {$etudiant['nom']}</li>
        <li><strong>Email :</strong> {$etudiant['email']}</li>
        <li><strong>Niveau d'étude :</strong> {$etudiant['niveau_etude']}</li>
        <li><strong>Domaine d'étude :</strong> {$etudiant['domaine_etude']}</li>
        <li><strong>École :</strong> {$etudiant['ecole']}</li>
    </ul>
    
    <h3>Prochaines étapes :</h3>
    <ol>
        <li><strong>Vérification des dossiers :</strong> D'ici 48h, vous recevrez un email confirmant l'acceptation de votre dossier</li>
        <li><strong>Épreuves qualificatives :</strong> Janvier 2025 (vous recevrez les détails par email)</li>
        <li><strong>Finale :</strong> Mars 2025</li>
    </ol>
    
    <p><strong>Date limite d'inscription :</strong> 15 décembre 2024</p>
    
    <p>Vous pouvez consulter la liste des inscrits et les informations actualisées sur notre site.</p>
    
    <p style='text-align: center;'>
        <a href='http://localhost/TP1-php-inscription-concours/' class='btn'>Accéder au site du concours</a>
    </p>
    
    <p><strong>Important :</strong> Conservez cet email comme preuve de votre inscription.</p>
    ";
    
    return envoyerEmail($etudiant['email'], $etudiant['prenom'], $sujet, $message);
}

// Vérifier si la table existe
function checkDatabase() {
    $pdo = getConnection();
    $tableExists = $pdo->query("SHOW TABLES LIKE 'etudiants'")->rowCount() > 0;
    
    if (!$tableExists) {
        die('<div class="alert alert-danger">La table "etudiants" n\'existe pas. Veuillez exécuter le script database.sql</div>');
    }
}
?>