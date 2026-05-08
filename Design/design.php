<?php

   INSTALLATION :
   1. Placer ce fichier à la racine du projet (même niveau que home.html)
   2. Installer PHPMailer via Composer :
         composer require phpmailer/phpmailer
   3. Configurer les variables SMTP ci-dessous avec vos identifiants Gmail
   4. Activer "Mots de passe d'application" dans votre compte Google

   ═══════════════════════════════════════════════════════════════ */


/* CHARGEMENT DE PHPMAILER*/
 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';


/* EN-TÊTES — JSON uniquement, sécurité CORS*/

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Accepte uniquement les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);
    exit;
}


/* CONFIGURATION SMTP — À MODIFIER */
  
 
define('SMTP_HOST',     'smtp.gmail.com');           // Serveur SMTP Gmail
define('SMTP_PORT',     587);                         // Port TLS
define('SMTP_USERNAME', 'kingtechdesign28@gmail.com'); // Votre email Gmail
define('SMTP_PASSWORD', 'votre_mot_de_passe_app');   // Mot de passe d'application Google
define('MAIL_FROM',     'kingtechdesign28@gmail.com'); // Expéditeur
define('MAIL_FROM_NAME','KingTech Design');            // Nom expéditeur
define('MAIL_TO',       'kingtechdesign28@gmail.com'); // Destinataire (email de réception)
define('MAIL_TO_NAME',  'KingTech Design — Équipe');   // Nom destinataire


/* FONCTION DE NETTOYAGE / SÉCURITÉ DES DONNÉES  */
   

function sanitize(string $data): string {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}


/*  RÉCUPÉRATION ET VALIDATION DES CHAMPS*/
  
 
$errors = [];

// Nom complet
$nom = isset($_POST['Nomcomp']) ? sanitize($_POST['Nomcomp']) : '';
if (strlen($nom) < 2) {
    $errors['nom'] = 'Le nom complet est requis (minimum 2 caractères).';
}

// Email
$email = isset($_POST['Email']) ? sanitize($_POST['Email']) : '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Adresse email invalide.';
}

// Service souhaité
$service = isset($_POST['Formation souhaitée']) ? sanitize($_POST['Formation souhaitée']) : '';
if (strlen($service) < 2) {
    $errors['service'] = 'Veuillez indiquer le service souhaité.';
}

// Message
$message = isset($_POST['Message']) ? sanitize($_POST['Message']) : '';
if (strlen($message) < 10) {
    $errors['message'] = 'Le message doit contenir au moins 10 caractères.';
}

// Si des erreurs existent → retourner sans envoyer
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Données invalides.',
        'errors'  => $errors
    ]);
    exit;
}


/* PROTECTION ANTI-SPAM (HONEYPOT)
   Champ caché dans le formulaire HTML :
   <input type="text" name="website" style="display:none">
   Si un bot remplit ce champ → on bloque l'envoi */
   

if (!empty($_POST['website'])) {
    http_response_code(200); // On feint le succès pour ne pas alerter le bot
    echo json_encode(['success' => true, 'message' => 'Message envoyé.']);
    exit;
}


/* LIMITATION DU TAUX D'ENVOI (Rate Limiting)
   Empêche quelqu'un d'envoyer plusieurs fois
   rapidement depuis la même IP */
   

session_start();

$ip         = $_SERVER['REMOTE_ADDR'];
$now        = time();
$cooldown   = 60; // secondes entre deux envois

if (isset($SESSION['last_submission' . $ip])) {
    $elapsed = $now - $SESSION['last_submission' . $ip];
    if ($elapsed < $cooldown) {
        $remaining = $cooldown - $elapsed;
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => "Trop de tentatives. Veuillez patienter {$remaining} secondes avant de réessayer."
        ]);
        exit;
    }
}

// Enregistre le timestamp de cet envoi
$SESSION['last_submission' . $ip] = $now;


/* CONSTRUCTION DU CORPS DE L'EMAIL (HTML) */
   
$emailBody = "
<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <style>
        body        { font-family: 'DM Sans', Arial, sans-serif; background:#f9fafb; margin:0; padding:20px; }
        .container  { max-width:600px; margin:0 auto; background:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 4px 24px rgba(0,0,0,.08); }
        .header     { background:linear-gradient(135deg, #1a3a8f 0%, #122970 100%); padding:32px; text-align:center; }
        .header h1  { color:#ffffff; font-size:22px; margin:0; font-weight:700; }
        .header p   { color:#93c5fd; font-size:13px; margin:8px 0 0; }
        .body       { padding:32px; }
        .field      { margin-bottom:20px; }
        .label      { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:#6b7280; margin-bottom:6px; }
        .value      { font-size:15px; color:#1f2937; background:#f3f4f6; padding:12px 16px; border-radius:10px; border-left:3px solid #3eb489; }
        .message-box{ background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:20px; margin-top:8px; }
        .message-box p { font-size:14px; color:#374151; line-height:1.7; margin:0; }
        .footer     { background:#1a3a8f; padding:20px 32px; text-align:center; }
        .footer p   { color:#93c5fd; font-size:12px; margin:0; }
        .badge      { display:inline-block; background:#f97316; color:#fff; font-size:11px; font-weight:700; padding:4px 12px; border-radius:20px; margin-bottom:16px; }
    </style>
</head>
<body>
    <div class='container'>

        <!-- Header -->
        <div class='header'>
            <span class='badge'>Nouveau message</span>
            <h1>KingTech Design</h1>
            <p>Vous avez reçu une nouvelle demande de contact</p>
        </div>

        <!-- Body -->
        <div class='body'>

            <div class='field'>
                <div class='label'>👤 Nom complet</div>
                <div class='value'>" . htmlspecialchars($nom) . "</div>
            </div>

            <div class='field'>
                <div class='label'>📧 Adresse email</div>
                <div class='value'><a href='mailto:" . htmlspecialchars($email) . "' style='color:#1a3a8f;'>" . htmlspecialchars($email) . "</a></div>
            </div>

            <div class='field'>
                <div class='label'>🎨 Service souhaité</div>
                <div class='value'>" . htmlspecialchars($service) . "</div>
            </div>

            <div class='field'>
                <div class='label'>💬 Message</div>
                <div class='message-box'>
                    <p>" . nl2br(htmlspecialchars($message)) . "</p>
                </div>
            </div>

        </div>

        <!-- Footer -->
        <div class='footer'>
            <p>© 2026 KingTech Design — Filiale du groupe KingTech | Yaoundé, Cameroun</p>
        </div>

    </div>
</body>
</html>
";


/* EMAIL DE CONFIRMATION ENVOYÉ AU CLIENT*/
   
$confirmationBody = "
<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <style>
        body        { font-family: Arial, sans-serif; background:#f9fafb; margin:0; padding:20px; }
        .container  { max-width:600px; margin:0 auto; background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 4px 24px rgba(0,0,0,.08); }
        .header     { background:linear-gradient(135deg, #1a3a8f 0%, #122970 100%); padding:32px; text-align:center; }
        .header h1  { color:#fff; font-size:22px; margin:0; }
        .header p   { color:#93c5fd; font-size:13px; margin:8px 0 0; }
        .body       { padding:32px; }
        .body p     { font-size:15px; color:#374151; line-height:1.8; }
        .highlight  { background:#f0fdf4; border-left:4px solid #3eb489; padding:16px 20px; border-radius:0 10px 10px 0; margin:20px 0; }
        .btn        { display:inline-block; background:#f97316; color:#fff; padding:14px 28px; border-radius:30px; text-decoration:none; font-weight:700; font-size:14px; margin-top:8px; }
        .footer     { background:#1a3a8f; padding:20px 32px; text-align:center; }
        .footer p   { color:#93c5fd; font-size:12px; margin:4px 0; }
    </style>
</head>
<body>
    <div class='container'>

        <div class='header'>
            <h1>KingTech Design</h1>
            <p>Confirmation de votre demande</p>
        </div>

        <div class='body'>
            <p>Bonjour <strong>" . htmlspecialchars($nom) . "</strong>,</p>

            <p>Nous avons bien reçu votre message concernant <strong>" . htmlspecialchars($service) . "</strong>.</p>

            <div class='highlight'>
                <p style='margin:0; font-size:14px; color:#166534;'>
                    ✅ Notre équipe vous répondra dans les <strong>24 heures</strong> ouvrées.
                </p>
            </div>

            <p>En attendant, vous pouvez nous contacter directement :</p>
            <ul style='color:#374151; font-size:14px; line-height:2;'>
                <li>📧 <a href='mailto:kingtechdesign28@gmail.com' style='color:#1a3a8f;'>kingtechdesign28@gmail.com</a></li>
                <li>📞 +237 698 96 42 90</li>
                <li>💬 WhatsApp : <a href='https://wa.me/237698964290' style='color:#1a3a8f;'>Cliquez ici</a></li>
            </ul>

            <a href='https://www.kingtech.cm' class='btn'>Visiter notre site</a>
        </div>

        <div class='footer'>
            <p>© 2026 KingTech Design — Filiale du groupe KingTech</p>
            <p>Yaoundé, Cameroun</p>
        </div>

    </div>
</body>
</html>
";


/*  ENVOI DE L'EMAIL AVEC PHPMAILER*/
 
try {
    $mail = new PHPMailer(true);

    /* ── Paramètres SMTP ── */
    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USERNAME;
    $mail->Password   = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    /* ── Email vers KingTech Design (notification interne) ── */
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress(MAIL_TO, MAIL_TO_NAME);
    $mail->addReplyTo($email, $nom); // Permet de répondre directement au client

    $mail->isHTML(true);
    $mail->Subject = "📩 Nouvelle demande — {$service} — {$nom}";
    $mail->Body    = $emailBody;
    $mail->AltBody = "Nouveau message de {$nom} ({$email}) concernant : {$service}\n\n{$message}";

    $mail->send();


    /* ── Email de confirmation vers le client ── */
    $mailConfirm = new PHPMailer(true);
    $mailConfirm->isSMTP();
    $mailConfirm->Host       = SMTP_HOST;
    $mailConfirm->SMTPAuth   = true;
    $mailConfirm->Username   = SMTP_USERNAME;
    $mailConfirm->Password   = SMTP_PASSWORD;
    $mailConfirm->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mailConfirm->Port       = SMTP_PORT;
    $mailConfirm->CharSet    = 'UTF-8';

    $mailConfirm->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mailConfirm->addAddress($email, $nom);

    $mailConfirm->isHTML(true);
    $mailConfirm->Subject = "✅ KingTech Design — Confirmation de votre demande";
    $mailConfirm->Body    = $confirmationBody;
    $mailConfirm->AltBody = "Bonjour {$nom},\n\nNous avons bien reçu votre demande concernant : {$service}.\nNotre équipe vous répondra dans les 24h.\n\nKingTech Design";

    $mailConfirm->send();


    /* ── Réponse succès au JavaScript ── */
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Votre message a bien été envoyé. Vous recevrez une confirmation par email.'
    ]);

} catch (Exception $e) {
    /* ── Réponse erreur au JavaScript ── */
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "L'envoi a échoué : {$mail->ErrorInfo}"
    ]);
}
?>