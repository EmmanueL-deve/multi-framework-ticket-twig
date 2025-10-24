<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Twig\Loader\FilesystemLoader;
use Twig\Environment;

// Simple file paths
$templates = __DIR__ . '/../templates';
$dataFile = __DIR__ . '/../data/tickets.json';
$usersFile = __DIR__ . '/../data/users.json';

// start session
session_start();

$loader = new FilesystemLoader($templates);
$twig = new Environment($loader);

// load data helpers
function load_json($path){ if(!file_exists($path)) return []; return json_decode(file_get_contents($path), true) ?: []; }
function save_json($path, $data){ file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT)); }

// simple auth helpers
function set_session($user){ $_SESSION['ticketapp_session'] = ['token' => bin2hex(random_bytes(8)), 'user'=>$user, 'createdAt'=>time()*1000]; }
function clear_session(){ unset($_SESSION['ticketapp_session']); }
function get_session(){ return $_SESSION['ticketapp_session'] ?? null; }

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Routes
if ($uri === '/' || $uri === '') {
  echo $twig->render('home.twig', ['session'=>get_session()]);
  exit;
}

// Auth: login
if ($uri === '/auth/login' && $_SERVER['REQUEST_METHOD'] === 'GET') {
  echo $twig->render('auth_login.twig', ['session'=>get_session()]);
  exit;
}
if ($uri === '/auth/login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $_POST['email'] ?? '';
  $password = $_POST['password'] ?? '';
  $users = load_json($usersFile);
  $found = null;
  foreach($users as $u){ if($u['email'] === $email && (password_verify($password, $u['password']) || hash('sha256', $password) === $u['password'])){ $found = $u; break; } }
  if ($found) { set_session(['email'=>$found['email'],'name'=>$found['name']]); header('Location: /dashboard'); exit; }
  echo $twig->render('auth_login.twig', ['error'=>'Invalid credentials','old'=>['email'=>$email]]);
  exit;
}

// Auth: signup
if ($uri === '/auth/signup' && $_SERVER['REQUEST_METHOD'] === 'GET') {
  echo $twig->render('auth_signup.twig', ['session'=>get_session()]);
  exit;
}
if ($uri === '/auth/signup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $_POST['email'] ?? '';
  $password = $_POST['password'] ?? '';
  if (!$email || !$password) { echo $twig->render('auth_signup.twig', ['error'=>'Email and password required']); exit; }
  $users = load_json($usersFile);
  foreach($users as $u){ if($u['email'] === $email){ echo $twig->render('auth_signup.twig', ['error'=>'User already exists']); exit; } }
  $users[] = ['email'=>$email,'name'=>'EMIRATE','password'=>password_hash($password, PASSWORD_DEFAULT)];
  save_json($usersFile, $users);
  set_session(['email'=>$email,'name'=>'EMIRATE']);
  header('Location: /dashboard'); exit;
}

// Logout
if ($uri === '/logout') { clear_session(); header('Location: /auth/login'); exit; }

// Protect middleware
function require_auth(){ if(!isset($_SESSION['ticketapp_session'])){ header('Location: /auth/login'); exit; } }

// Dashboard
if ($uri === '/dashboard') {
  require_auth();
  $tickets = load_json($dataFile);
  $stats = ['total'=>count($tickets),'open'=>count(array_filter($tickets, fn($t)=>$t['status']==='open')),'closed'=>count(array_filter($tickets, fn($t)=>$t['status']==='closed'))];
  echo $twig->render('dashboard.twig', ['session'=>get_session(),'stats'=>$stats]);
  exit;
}

// Tickets list
if ($uri === '/tickets' && $_SERVER['REQUEST_METHOD'] === 'GET') {
  require_auth();
  $tickets = load_json($dataFile);
  echo $twig->render('tickets.twig', ['session'=>get_session(), 'tickets'=>$tickets]);
  exit;
}

// New ticket form
if ($uri === '/tickets/new' && $_SERVER['REQUEST_METHOD'] === 'GET') {
  require_auth();
  echo $twig->render('tickets.twig', ['session'=>get_session(), 'tickets'=>load_json($dataFile), 'ticket_form'=>['action'=>'/tickets/create']]);
  exit;
}

// Create ticket
if ($uri === '/tickets/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  require_auth();
  $title = trim($_POST['title'] ?? ''); $description = trim($_POST['description'] ?? ''); $status = $_POST['status'] ?? '';
  $errors = [];
  if(!$title) $errors['title']='Title is required';
  if(!in_array($status,['open','in_progress','closed'])) $errors['status']='Choose a valid status';
  if($errors){ echo $twig->render('tickets.twig', ['session'=>get_session(),'tickets'=>load_json($dataFile),'ticket_form'=>array_merge($_POST,['action'=>'/tickets/create']),'form_errors'=>$errors]); exit; }
  $tickets = load_json($dataFile);
  $id = uniqid();
  $tickets[] = ['id'=>$id,'title'=>$title,'description'=>$description,'status'=>$status,'priority'=>$_POST['priority']??'medium','createdAt'=>time()*1000];
  save_json($dataFile,$tickets);
  header('Location: /tickets'); exit;
}

// Edit form
if (preg_match('#^/tickets/edit/([^/]+)$#', $uri, $m) && $_SERVER['REQUEST_METHOD'] === 'GET') {
  require_auth();
  $id = $m[1]; $tickets = load_json($dataFile);
  $found = null; foreach($tickets as $t){ if($t['id']===$id) $found=$t; }
  if(!$found){ header('Location:/tickets'); exit; }
  echo $twig->render('tickets.twig', ['session'=>get_session(),'tickets'=>$tickets,'ticket_form'=>array_merge($found,['action'=>'/tickets/update/'.$id])]); exit;
}

// Update ticket
if (preg_match('#^/tickets/update/([^/]+)$#', $uri, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
  require_auth();
  $id = $m[1]; $tickets = load_json($dataFile); $found=false;
  foreach($tickets as &$t){ if($t['id']===$id){ $t['title']=trim($_POST['title'] ?? ''); $t['description']=trim($_POST['description'] ?? ''); $t['status']=$_POST['status'] ?? ''; $t['priority']= $_POST['priority'] ?? 'medium'; $found=true; break; } }
  if(!$found){ header('Location:/tickets'); exit; }
  save_json($dataFile,$tickets);
  header('Location:/tickets'); exit;
}

// Delete ticket
if ($uri === '/tickets/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
  require_auth();
  $id = $_POST['id'] ?? ''; $tickets = load_json($dataFile);
  $tickets = array_filter($tickets, fn($t)=>$t['id'] !== $id);
  save_json($dataFile, array_values($tickets));
  header('Location:/tickets'); exit;
}

// static assets serve (basic)
if (preg_match('#^/assets/(.*)$#', $uri, $m)) {
  $file = __DIR__ . '/../public/assets/' . $m[1];
  if (file_exists($file)) {
    $mime = mime_content_type($file);
    header('Content-Type: ' . $mime);
    readfile($file);
    exit;
  }
}

// fallback 404
http_response_code(404);
echo $twig->render('layout.twig', ['session'=>get_session(),'content'=>'<h2>Not found</h2>']);
