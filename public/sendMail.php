<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Autoload de Composer (PHPMailer)
require __DIR__ . '/../vendor/autoload.php';

// En prod, usa ruta ABSOLUTA fuera de public_html, p. ej.:
// $config = require '/home/USUARIO/secure/mail-config.php';
$config = require __DIR__ . '/../config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ============================
// CORS ESTRICTO (solo tu(s) dominio(s))
// ============================
$origin  = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = $config['cors']['allowed_origins'] ?? [];

if ($origin && in_array($origin, $allowed, true)) {
  header("Access-Control-Allow-Origin: $origin");
  header('Vary: Origin');
} else {
  // si quieres aceptar llamadas server-to-server sin ORIGIN, comenta este bloque
  http_response_code(403);
  echo json_encode(['success'=>false,'message'=>'Origin not allowed']);
  exit;
}

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success'=>false,'message'=>'Method not allowed']);
  exit;
}

// ============================
// INPUT (JSON o form-data simple)
// ============================
$raw = file_get_contents('php://input');
$in  = json_decode($raw ?: '[]', true);
if (!is_array($in) || empty($in)) {
  $in = $_POST; // fallback si envías form-data
}

$name  = trim($in['fullName']   ?? $in['name'] ?? '');
$email = trim($in['email']      ?? '');
$phone = trim($in['telephone']  ?? $in['phone'] ?? '');
$msg   = trim($in['message']    ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($msg) < 5) {
  http_response_code(422);
  echo json_encode(['success'=>false,'message'=>'Datos inválidos']);
  exit;
}

// ============================
// Helper PHPMailer
// ============================
function makeMailer(array $cfg): PHPMailer {
  $m = new PHPMailer(true);
  $m->isSMTP();
  $m->Host       = $cfg['smtp']['host'];
  $m->Port       = $cfg['smtp']['port'];
  $m->SMTPAuth   = true;
  $m->Username   = $cfg['smtp']['user'];
  $m->Password   = $cfg['smtp']['pass'];
  $m->CharSet    = 'UTF-8';
  $m->isHTML(true);
  $m->Timeout    = 20;
  $m->setFrom($cfg['smtp']['from_email'], $cfg['smtp']['from_name']);
  $m->SMTPSecure = ($cfg['smtp']['encryption'] === 'ssl')
      ? PHPMailer::ENCRYPTION_SMTPS    // 465
      : PHPMailer::ENCRYPTION_STARTTLS; // 587
  return $m;
}

// ============================
// Envío
// ============================
try {
  // 1) Confirmación al usuario con tu plantilla
  $tpl = file_get_contents(__DIR__ . '/../templates/sendMail.html');
  $htmlUser = str_replace(
    ['{{name}}','{{email}}','{{telephone}}','{{message}}'],
    [htmlspecialchars($name), htmlspecialchars($email), htmlspecialchars($phone), nl2br(htmlspecialchars($msg))],
    $tpl
  );

  $user = makeMailer($config);
  $user->addAddress($email, $name);
  $user->Subject = '¡Hemos recibido tu mensaje!';
  $user->Body    = $htmlUser;
  $user->AltBody = "Hola $name,\n\nHemos recibido tu mensaje. No respondas a este correo.\n\nEquipo NL SOLUTIONS TI";
  $user->send();

  // 2) (Opcional) Aviso interno
  if (!empty($config['smtp']['admin_to'])) {
    $admin = makeMailer($config);
    $admin->addAddress($config['smtp']['admin_to']);
    $admin->Subject = "Nuevo mensaje de contacto: $name";
    $admin->Body    = "<b>Nombre:</b> ".htmlspecialchars($name)."<br>"
                    . "<b>Email:</b> ".htmlspecialchars($email)."<br>"
                    . "<b>Teléfono:</b> ".htmlspecialchars($phone)."<br><br>"
                    . "<b>Mensaje:</b><br>".nl2br(htmlspecialchars($msg));
    $admin->AltBody = "Nombre: $name\nEmail: $email\nTeléfono: $phone\n\nMensaje:\n$msg";
    $admin->send();
  }

  echo json_encode(['success'=>true]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'Mailer error: '.$e->getMessage()]);
}
