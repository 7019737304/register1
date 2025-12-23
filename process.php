<?php
session_start();
header('X-Content-Type-Options: nosniff');

// Allow only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Method Not Allowed";
    exit;
}

// Basic CSRF
if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    http_response_code(400);
    echo "Invalid request (CSRF).";
    exit;
}

// Helper sanitize
function clean($k) {
    return htmlspecialchars(trim((string)$k), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// Get inputs
$fullname = clean($_POST['fullname'] ?? '');
$email    = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$phone    = clean($_POST['phone'] ?? '');
$dob      = clean($_POST['dob'] ?? '');
$gender   = clean($_POST['gender'] ?? '');
$qual     = clean($_POST['qualification'] ?? '');
$skills   = clean($_POST['skills'] ?? '');
$bio      = clean($_POST['bio'] ?? '');

// Server-side validation
$errors = [];
if ($fullname === '') $errors[] = "Full name is required.";
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "A valid email is required.";
if ($dob !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) $errors[] = "Invalid date of birth format.";

// File upload handling (optional photo)
$photoUrl = '';
if (!empty($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['photo'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Photo upload error.";
    } else {
        // size limit ~ 3MB
        if ($file['size'] > 3 * 1024 * 1024) $errors[] = "Photo too large (max 3MB).";

        // MIME check
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
        if (!isset($allowed[$mime])) {
            $errors[] = "Unsupported photo type. Use JPG, PNG or WEBP.";
        } else {
            $ext = $allowed[$mime];
            $uploadsDir = __DIR__ . '/uploads';
            if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);

            // unique filename
            $base = bin2hex(random_bytes(8));
            $filename = sprintf('%s.%s', $base, $ext);
            $dest = $uploadsDir . '/' . $filename;
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                $errors[] = "Failed to save photo.";
            } else {
                // create accessible URL path (assumes script is in public web root)
                $photoUrl = 'uploads/' . $filename;
            }
        }
    }
}

if (!empty($errors)) {
    // return as JSON with 400 so AJAX can show them
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['errors'=>$errors]);
    exit;
}

// Format skills into chips
$skillChips = '';
if ($skills !== '') {
    $arr = array_filter(array_map('trim', explode(',', $skills)));
    foreach ($arr as $s) {
        $skillChips .= '<span class="chip">' . clean($s) . '</span> ';
    }
}

// Prepare formatted HTML (this is returned to the page and embedded into #resultArea)
$resultHtml = '<article class="application-card">';
$resultHtml .= '<header class="app-header">';
if ($photoUrl !== '') {
    $resultHtml .= '<img class="avatar" src="'. clean($photoUrl) .'" alt="Profile">';
}
$resultHtml .= '<div class="app-title">';
$resultHtml .= '<h3>'. clean($fullname) .'</h3>';
$resultHtml .= '<p class="muted">'. clean($email) .' • '. clean($phone) .'</p>';
$resultHtml .= '</div></header>';

$resultHtml .= '<section class="app-section"><h4>Bio</h4><p>'. ($bio !== '' ? nl2br($bio) : '<em>No bio provided.</em>') .'</p></section>';
$resultHtml .= '<section class="app-section"><h4>Qualification</h4><p>'. ($qual !== '' ? clean($qual) : '<em>Not specified</em>') .'</p></section>';
if ($skillChips !== '') $resultHtml .= '<section class="app-section"><h4>Skills</h4><p>'.$skillChips.'</p></section>';
if ($dob !== '' || $gender !== '') {
    $resultHtml .= '<section class="app-section"><h4>Personal</h4><p>';
    if ($dob !== '') $resultHtml .= 'DOB: '. clean($dob) .'<br>';
    if ($gender !== '') $resultHtml .= 'Gender: '. clean($gender) .'<br>';
    $resultHtml .= '</p></section>';
}
$resultHtml .= '<footer class="app-footer"><small class="muted">Submitted on '. date('d M Y H:i') .'</small></footer>';
$resultHtml .= '</article>';

// Return success with HTML
header('Content-Type: application/json');
echo json_encode(['success'=>true, 'html'=>$resultHtml]);
exit;
