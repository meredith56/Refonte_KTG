<?php

declare(strict_types=1);

/* ── Configuration  */
define('ALLOWED_ORIGIN',  'https://votre-domaine.com');   // Remplacer par votre domaine
define('RECIPIENT_EMAIL', 'ktisservices@gmail.com');
define('SENDER_NAME',     'KingTech Travel');
define('SITE_NAME',       'KingTech Travel');

/* ── En-têtes HTTP  */
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

/* ── CORS (décommenter si API cross-origin)*/
// header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
// header('Access-Control-Allow-Methods: POST');
// header('Access-Control-Allow-Headers: Content-Type');

/* ── Méthode uniquement POST  */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}


/* FONCTIONS UTILITAIRES*/

/**
 * Nettoie et échappe une valeur de formulaire.
 */
function cleanInput(string $value): string
{
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/**
 * Valide une adresse email.
 */
function isValidEmail(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Renvoie une réponse JSON puis arrête le script.
 */
function jsonResponse(bool $success, string $message, int $httpCode = 200): never
{
    http_response_code($httpCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Journalise les erreurs dans un fichier log.
 */
function logError(string $context, string $error): void
{
    $logDir  = __DIR__ . '/logs';
    $logFile = $logDir . '/contact_errors.log';

    if (!is_dir($logDir)) {
        mkdir($logDir, 0750, true);
    }

    $entry = sprintf(
        "[%s] [%s] %s\n",
        date('Y-m-d H:i:s'),
        $context,
        $error
    );

    file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}


/* PROTECTION CSRF (token en session) */
   
session_start();

/*
 * Pour activer la vérification CSRF :
 * 1. Dans votre HTML, ajoutez un champ caché dans le formulaire :
 *      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
 * 2. Générez le token à chaque chargement de page (dans un fichier PHP) :
 *      if (empty($_SESSION['csrf_token'])) {
 *          $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
 *      }
 * 3. Décommentez le bloc ci-dessous :
 */

/*
if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    jsonResponse(false, 'Token de sécurité invalide. Veuillez rafraîchir la page.', 403);
}
// Régénérer le token après validation
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
*/


/* RATE LIMITING — anti-spam simple en session */

$rateLimitKey    = 'contact_last_submit';
$rateLimitDelay  = 60; // secondes entre deux soumissions

if (isset($_SESSION[$rateLimitKey])) {
    $elapsed = time() - $_SESSION[$rateLimitKey];
    if ($elapsed < $rateLimitDelay) {
        $wait = $rateLimitDelay - $elapsed;
        jsonResponse(
            false,
            "Merci de patienter {$wait} seconde(s) avant d'envoyer un nouveau message.",
            429
        );
    }
}


/* RÉCUPÉRATION & NETTOYAGE DES CHAMPS */
   
$nomComplet        = cleanInput($_POST['Nomcomp']             ?? '');
$email             = cleanInput($_POST['Email']               ?? '');
$serviceSouhaite   = cleanInput($_POST['Service_souhaite']    ?? '');
$paysDestination   = cleanInput($_POST['Pays_de_destination'] ?? '');
$formationSouhaitee = cleanInput($_POST['Formation_souhaitee'] ?? '');
$messageTexte      = cleanInput($_POST['Message']             ?? '');


/* VALIDATION CÔTÉ SERVEUR */
   
$errors = [];

if (mb_strlen($nomComplet) < 2) {
    $errors[] = 'Le nom complet est requis (minimum 2 caractères).';
}

if (!isValidEmail($email)) {
    $errors[] = "L'adresse email est invalide.";
}

if (mb_strlen($messageTexte) < 10) {
    $errors[] = 'Le message est trop court (minimum 10 caractères).';
}

if (mb_strlen($messageTexte) > 5000) {
    $errors[] = 'Le message est trop long (maximum 5 000 caractères).';
}

/* Vérification honeypot (champ piège anti-bot) */
if (!empty($_POST['website'])) {
    /* Un bot a rempli le champ caché — on rejette silencieusement */
    jsonResponse(true, 'Message envoyé avec succès !');
}

if (!empty($errors)) {
    jsonResponse(false, implode(' | ', $errors), 422);
}

/* CONSTRUCTION DU CORPS DE L'EMAIL  */
  
$subject = "Nouvelle demande de contact — {$nomComplet} | " . SITE_NAME;

/* Email en texte brut (fallback) */
$bodyText = <<<TXT
Nouvelle demande reçue via le formulaire de contact de KingTech Travel.

INFORMATIONS DU DEMANDEUR

Nom complet        : {$nomComplet}
Email              : {$email}
Service souhaité   : {$serviceSouhaite}
Pays de destination: {$paysDestination}
Formation souhaitée: {$formationSouhaitee}

  MESSAGE

{$messageTexte}

Date de réception  : {$_SERVER['REQUEST_TIME_FLOAT']}
Adresse IP         : {$_SERVER['REMOTE_ADDR']}
User-Agent         : {$_SERVER['HTTP_USER_AGENT']}

Cet email a été généré automatiquement par KingTech Travel.
TXT;

/* Email HTML (version riche) */
$bodyHtml = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nouvelle demande — KingTech Travel</title>
</head>
<body style="margin:0;padding:0;background:#f4f7ff;font-family:'DM Sans',Arial,sans-serif;">

  <!-- Wrapper -->
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7ff;padding:40px 20px;">
    <tr>
      <td align="center">
        <table width="600" cellpadding="0" cellspacing="0"
               style="background:#ffffff;border-radius:16px;overflow:hidden;
                      box-shadow:0 4px 24px rgba(0,0,0,0.08);max-width:600px;width:100%;">

          <!-- Header -->
          <tr>
            <td style="background:linear-gradient(135deg,#1a3a8f 0%,#122970 100%);
                        padding:32px 40px;text-align:center;">
              <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:700;
                          letter-spacing:-0.5px;">
                KingTech <span style="color:#f97316;">Travel</span>
              </h1>
              <p style="margin:6px 0 0;color:rgba(255,255,255,.7);font-size:13px;">
                Agence de voyage &amp; Immigration
              </p>
            </td>
          </tr>

          <!-- Alert banner -->
          <tr>
            <td style="background:#f97316;padding:12px 40px;text-align:center;">
              <p style="margin:0;color:#ffffff;font-size:13px;font-weight:600;">
                📩 Nouvelle demande de contact reçue
              </p>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:36px 40px;">
              <h2 style="margin:0 0 24px;font-size:18px;color:#1a3a8f;font-weight:700;">
                Informations du demandeur
              </h2>

              <!-- Info table -->
              <table width="100%" cellpadding="0" cellspacing="0"
                     style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                <tr style="background:#f8faff;">
                  <td style="padding:12px 16px;font-size:13px;color:#64748b;font-weight:600;width:40%;border-bottom:1px solid #e2e8f0;">
                    Nom complet
                  </td>
                  <td style="padding:12px 16px;font-size:13px;color:#1e293b;border-bottom:1px solid #e2e8f0;">
                    {$nomComplet}
                  </td>
                </tr>
                <tr>
                  <td style="padding:12px 16px;font-size:13px;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">
                    Email
                  </td>
                  <td style="padding:12px 16px;font-size:13px;border-bottom:1px solid #e2e8f0;">
                    <a href="mailto:{$email}" style="color:#1a3a8f;text-decoration:none;">{$email}</a>
                  </td>
                </tr>
                <tr style="background:#f8faff;">
                  <td style="padding:12px 16px;font-size:13px;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">
                    Service souhaité
                  </td>
                  <td style="padding:12px 16px;font-size:13px;color:#1e293b;border-bottom:1px solid #e2e8f0;">
                    {$serviceSouhaite}
                  </td>
                </tr>
                <tr>
                  <td style="padding:12px 16px;font-size:13px;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;">
                    Pays de destination
                  </td>
                  <td style="padding:12px 16px;font-size:13px;color:#1e293b;border-bottom:1px solid #e2e8f0;">
                    {$paysDestination}
                  </td>
                </tr>
                <tr style="background:#f8faff;">
                  <td style="padding:12px 16px;font-size:13px;color:#64748b;font-weight:600;">
                    Formation souhaitée
                  </td>
                  <td style="padding:12px 16px;font-size:13px;color:#1e293b;">
                    {$formationSouhaitee}
                  </td>
                </tr>
              </table>

              <!-- Message -->
              <h2 style="margin:28px 0 12px;font-size:18px;color:#1a3a8f;font-weight:700;">
                Message
              </h2>
              <div style="background:#f8faff;border:1px solid #e2e8f0;border-radius:12px;
                          padding:20px;font-size:14px;color:#334155;line-height:1.7;">
                {$messageTexte}
              </div>

              <!-- Reply CTA -->
              <div style="text-align:center;margin-top:32px;">
                <a href="mailto:{$email}?subject=Re: Votre demande — KingTech Travel"
                   style="display:inline-block;background:#f97316;color:#ffffff;
                          font-weight:700;font-size:14px;padding:14px 32px;
                          border-radius:50px;text-decoration:none;
                          box-shadow:0 4px 16px rgba(249,115,22,.3);">
                  ✉️ Répondre à {$nomComplet}
                </a>
              </div>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background:#f8faff;border-top:1px solid #e2e8f0;
                        padding:20px 40px;text-align:center;">
              <p style="margin:0;font-size:11px;color:#94a3b8;">
                Reçu le <?= date('d/m/Y à H:i') ?> · IP : <?= htmlspecialchars($_SERVER['REMOTE_ADDR']) ?>
              </p>
              <p style="margin:6px 0 0;font-size:11px;color:#cbd5e1;">
                © <?= date('Y') ?> KingTech Travel — Filiale du groupe KingTech
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>

</body>
</html>
HTML;


/*  EN-TÊTES MAIL (multipart/alternative)*/
    
$boundary  = '----=_Part_' . md5(uniqid((string) mt_rand(), true));
$fromEmail = 'noreply@votre-domaine.com';    // Remplacer par votre domaine

$headers  = "From: " . SENDER_NAME . " <{$fromEmail}>\r\n";
$headers .= "Reply-To: {$nomComplet} <{$email}>\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
$headers .= "X-Priority: 1\r\n";


/* ============================================================
   8. CORPS MULTIPART
   ============================================================ */
$fullBody  = "--{$boundary}\r\n";
$fullBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
$fullBody .= "Content-Transfer-Encoding: base64\r\n\r\n";
$fullBody .= chunk_split(base64_encode($bodyText)) . "\r\n";

$fullBody .= "--{$boundary}\r\n";
$fullBody .= "Content-Type: text/html; charset=UTF-8\r\n";
$fullBody .= "Content-Transfer-Encoding: base64\r\n\r\n";
$fullBody .= chunk_split(base64_encode($bodyHtml)) . "\r\n";

$fullBody .= "--{$boundary}--";


/* ENVOI DU MAIL + EMAIL DE CONFIRMATION AU CLIENT */

$sent = mail(
    RECIPIENT_EMAIL,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $fullBody,
    $headers
);

if (!$sent) {
    logError('mail()', "Échec d'envoi pour {$email}");
    jsonResponse(false, 'Une erreur est survenue lors de l\'envoi. Veuillez réessayer.', 500);
}

/* ── Email de confirmation automatique au client ─────────── */
$confirmSubject = "Votre demande a bien été reçue — " . SITE_NAME;

$confirmHtml = <<<CONFIRM
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Confirmation — KingTech Travel</title>
</head>
<body style="margin:0;padding:0;background:#f4f7ff;font-family:'DM Sans',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7ff;padding:40px 20px;">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0"
               style="background:#fff;border-radius:16px;overflow:hidden;
                      box-shadow:0 4px 24px rgba(0,0,0,0.08);max-width:560px;width:100%;">

          <tr>
            <td style="background:linear-gradient(135deg,#1a3a8f 0%,#122970 100%);
                        padding:32px 40px;text-align:center;">
              <h1 style="margin:0;color:#fff;font-size:24px;font-weight:700;">
                KingTech <span style="color:#f97316;">Travel</span>
              </h1>
            </td>
          </tr>

          <tr>
            <td style="padding:36px 40px;text-align:center;">
              <div style="width:64px;height:64px;background:#3eb48920;border-radius:50%;
                          display:inline-flex;align-items:center;justify-content:center;
                          margin-bottom:20px;">
                <span style="font-size:28px;">✅</span>
              </div>
              <h2 style="margin:0 0 12px;font-size:20px;color:#1a3a8f;">
                Demande bien reçue, {$nomComplet} !
              </h2>
              <p style="margin:0 0 24px;font-size:14px;color:#64748b;line-height:1.7;">
                Merci de nous avoir contactés. Notre équipe a bien reçu votre demande
                et vous répondra dans les plus brefs délais (généralement sous 24 h ouvrées).
              </p>
              <div style="background:#f8faff;border-radius:12px;padding:16px 20px;
                          text-align:left;font-size:13px;color:#475569;margin-bottom:24px;">
                <strong>Récapitulatif de votre demande :</strong><br><br>
                📌 Service : {$serviceSouhaite}<br>
                🌍 Destination : {$paysDestination}<br>
                📚 Formation : {$formationSouhaitee}
              </div>
              <p style="font-size:13px;color:#94a3b8;margin:0;">
                Pour toute urgence, contactez-nous directement :<br>
                <a href="mailto:ktisservices@gmail.com" style="color:#1a3a8f;">ktisservices@gmail.com</a>
                &nbsp;|&nbsp;
                <a href="https://wa.me/237671732551" style="color:#25D366;">WhatsApp</a>
              </p>
            </td>
          </tr>

          <tr>
            <td style="background:#f8faff;border-top:1px solid #e2e8f0;
                        padding:16px 40px;text-align:center;">
              <p style="margin:0;font-size:11px;color:#cbd5e1;">
                © {date('Y')} KingTech Travel — Filiale du groupe KingTech
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>
CONFIRM;

$confirmHeaders  = "From: " . SENDER_NAME . " <{$fromEmail}>\r\n";
$confirmHeaders .= "MIME-Version: 1.0\r\n";
$confirmHeaders .= "Content-Type: text/html; charset=UTF-8\r\n";
$confirmHeaders .= "Content-Transfer-Encoding: base64\r\n";

/* On envoie la confirmation mais on ne bloque pas si ça échoue */
mail(
    $email,
    '=?UTF-8?B?' . base64_encode($confirmSubject) . '?=',
    chunk_split(base64_encode($confirmHtml)),
    $confirmHeaders
);


/*  RATE LIMIT — enregistrer le timestamp de la soumission   */
  
$_SESSION[$rateLimitKey] = time();


/*  ENREGISTREMENT EN BASE DE DONNÉES (optionnel) */
  
/*
 * Décommentez et configurez ce bloc pour sauvegarder les demandes en BDD.
 *
 * Créez d'abord la table :
 *
 * CREATE TABLE IF NOT EXISTS `contact_requests` (
 *   `id`                INT          UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 *   `nom_complet`       VARCHAR(150) NOT NULL,
 *   `email`             VARCHAR(255) NOT NULL,
 *   `service_souhaite`  VARCHAR(100) DEFAULT NULL,
 *   `pays_destination`  VARCHAR(100) DEFAULT NULL,
 *   `formation`         VARCHAR(150) DEFAULT NULL,
 *   `message`           TEXT         NOT NULL,
 *   `ip_address`        VARCHAR(45)  DEFAULT NULL,
 *   `user_agent`        VARCHAR(512) DEFAULT NULL,
 *   `created_at`        DATETIME     DEFAULT CURRENT_TIMESTAMP
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 */

/*
try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=kingtech_travel;charset=utf8mb4',
        'db_user',       // ← remplacer
        'db_password',   // ← remplacer
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    $stmt = $pdo->prepare("
        INSERT INTO contact_requests
            (nom_complet, email, service_souhaite, pays_destination, formation, message, ip_address, user_agent)
        VALUES
            (:nom, :email, :service, :pays, :formation, :message, :ip, :ua)
    ");

    $stmt->execute([
        ':nom'       => $nomComplet,
        ':email'     => $email,
        ':service'   => $serviceSouhaite,
        ':pays'      => $paysDestination,
        ':formation' => $formationSouhaitee,
        ':message'   => $messageTexte,
        ':ip'        => $_SERVER['REMOTE_ADDR'] ?? null,
        ':ua'        => $_SERVER['HTTP_USER_AGENT'] ?? null,
    ]);

} catch (PDOException $e) {
    logError('PDO', $e->getMessage());
    // On ne bloque pas : l'email a déjà été envoyé avec succès
}
*/


/* RÉPONSE FINALE*/
   
jsonResponse(true, 'Votre message a été envoyé avec succès ! Nous vous répondrons dans les 24 h ouvrées.');
