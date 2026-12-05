<?php
require_once __DIR__ . '/vendor/autoload.php'; // Include Composer's autoload for dotenv

// Load environment variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Database configuration from .env
$dbHost = $_ENV['DB_HOST'];
$dbName = $_ENV['DB_NAME'];
$dbUser = $_ENV['DB_USER'];
$dbPass = $_ENV['DB_PASS'];

try {
    // Create a PDO connection
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Function to sanitize input data
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Function to determine the source of the form data
function getFormData() {
    // Check if POST data is available
    if (!empty($_POST)) {
        return $_POST;
    }

    // Check if JSON data is sent via stdin
    $input = file_get_contents('php://input');
    $jsonData = json_decode($input, true);
    if (json_last_error() === JSON_ERROR_NONE) {
        return $jsonData;
    }

    // Check if GET data is available as a last resort
    if (!empty($_GET)) {
        return $_GET;
    }

    return null;
}

function verifyRecaptcha($token, $secretKey) {
    $url = 'https://www.google.com/recaptcha/api/siteverify';

    $data = [
        'secret'   => $secretKey,
        'response' => $token
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) return false;

    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}

function blockRequest($why, $data=[]) {
    http_response_code(403);
    $out = ["_SERVER"=>$_SERVER, "reason"=>$why, "data"=>$data];
    file_put_contents("../logs/blocked.log", date("Y-m-d h:i:s") . "\n".json_encode($out)."\n", FILE_APPEND);
    $html = file_get_contents("403.html");
    print $html;
    exit;
}

$data = getFormData();

// HONEYPOT -- thegivehub.com is a dev site that is not live; nobody should be submitting
// forms here.  Answer like the real endpoint so scanners keep talking, but do nothing:
// no DB insert, no outbound email.  /root/honeypot-check reads the access log and bans
// the client IP (any POST to this site is an offender).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Thank you! We have received your submission.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $data) {

    if (!isset($_SERVER['HTTP_REFERER']) || !preg_match("/thegivehub.com/", $_SERVER['HTTP_REFERER']) || (isset($data['email']) && preg_match("/abuse|godaddy|postmaster|root|support/i", $data['email'])) || (isset($data['name']) && preg_match("/RobertWhito/i", $data['name']))) {
        blockRequest("Bad referrer or RobertWhito");
        exit;
    }
    // Define response array
    $response = ['success' => false, 'message' => ''];

    if (isset($data['form_type'])) {
        $formType = sanitizeInput($data['form_type']);
        
        if ($formType === 'volunteer') {
            if (!$data['g-recaptcha-response']) {
                blockRequest("no recaptcha", $data);
                exit;
            }
            $verified = verifyRecaptcha($data['g-recaptcha-response'], '6LcVSiIrAAAAAC8OChCAfBFO5t6I3GmBpZCijT4y');
            if (!$verified) {
                blockRequest("Invalid recaptcha token", $data);
                exit;
            }

            // Process Volunteer form
            $name = sanitizeInput($data['name'] ?? '');
            $email = sanitizeInput($data['email'] ?? '');
            $phone = sanitizeInput($data['phone'] ?? '');
            $availability = sanitizeInput($data['availability'] ?? '');
            $message = sanitizeInput($data['message'] ?? '');
            $names = preg_split("/\s/", $name, 2);
            $fname = array_shift($names);

            if (count($names)) {
                $lname = array_shift($names);
            } else {
                $lname = '';
            }

            // Insert into the database
            $sql = "INSERT INTO volunteers (name, email, phone, availability, message) VALUES (:name, :email, :phone, :availability, :message)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':phone' => $phone,
                ':availability' => $availability,
                ':message' => $message
            ]);
            
            $enc = ["first_name"=>rawurlencode($fname), "last_name"=>rawurlencode($lname), "email"=>rawurlencode($email)];
            $msg = file_get_contents("https://thegivehub.com/email/?subject=Welcome%20to%20The%20Give%20Hub.&first_name={$enc['first_name']}&last_name={$enc['last_name']}&to={$email}&url=https%3A%2F%2Fthegivehub.com%2Femail%2Fvolunteer.html");
            
            $response['success'] = true;
            $response['message'] = "We have sent an email to {$email}.\n\nThe message is from The Give Hub Support.\n\nFollow the instructions in the email to complete your volunteer profile.";


        } elseif ($formType === 'donor') {
            // Process Donate form
            $fname = sanitizeInput($data['first_name'] ?? '');
            $lname = sanitizeInput($data['last_name'] ?? '');
            $email = sanitizeInput($data['email'] ?? '');
            $amount = sanitizeInput($data['amount'] ?? 0);
            $message = sanitizeInput($data['message'] ?? '');

            if ($amount == "other") $amount = 5000;
            if ($amount == "") $amount = 0;
            // Insert into the database
            $sql = "INSERT INTO donations (first_name, last_name, email, amount, message) VALUES (:fname, :lname, :email, :amount, :message)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':fname' => $fname,
                ':lname' => $lname,
                ':email' => $email,
                ':amount' => $amount,
                ':message' => $message
            ]);
            $enc = ["first_name"=>rawurlencode($fname), "last_name"=>rawurlencode($lname), "email"=>rawurlencode($email), "amount"=>rawurlencode($amount)];
            $msg = file_get_contents("https://thegivehub.com/email/?subject=Welcome%20to%20The%20Give%20Hub.&first_name={$enc['first_name']}&last_name={$enc['last_name']}&to={$email}&url=https%3A%2F%2Fthegivehub.com%2Femail%2Fdonate.html");
            
            $response['success'] = true;
            $response['message'] = "We have sent a email message to {$email}.\n\nThe message is from The Give Hub Support.\n\nFollow the instructions there to complete your donation.";

        } elseif ($formType === 'newsletter') {
            // Newsletter signups are temporarily paused: this project is on hold
            // and the form (present on every page, with no bot protection) was
            // being hammered by automated signups, each of which fired a live
            // outbound email via email/index.php -> exim. Disabled at the single
            // shared endpoint rather than ripping the form out of ~130 pages.
            // No DB write, no outbound email. Re-enable (and add reCAPTCHA/
            // honeypot protection) if/when the project is active again.
            $response['success'] = false;
            $response['message'] = 'Newsletter signups are temporarily paused. Please check back later.';
        } elseif ($formType === 'contact') {
            // Process Contact form
            $name = sanitizeInput($data['name'] ?? '');
            $email = sanitizeInput($data['email'] ?? '');
            $subject = sanitizeInput($data['subject'] ?? '');
            $message = sanitizeInput($data['message'] ?? '');

            // Insert into the database
            $sql = "INSERT INTO contacts (name, email, subject, message) VALUES (:name, :email, :subject, :message)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':subject' => $subject,
                ':message' => $message
            ]);
            
            $msg = file_get_contents("https://thegivehub.com/email/?subject=Welcome%20to%20The%20Give%20Hub.&to={$email}&url=https%3A%2F%2Fthegivehub.com%2Femail%2Fcontactus.html");
            
            $response['success'] = true;
            $response['message'] = 'Contact form data saved successfully.';
        } else {
            $response['message'] = 'Invalid form type.';
        }
    } else {
        $response['message'] = 'Form type not specified.';
    }

    // Output response as JSON
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
} else {
    // Handle invalid request
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

function doVolunteer($data) {
    global $pdo;

    // Process Volunteer form
    $name = sanitizeInput($data['name'] ?? '');
    $email = sanitizeInput($data['email'] ?? '');
    $phone = sanitizeInput($data['phone'] ?? '');
    $availability = sanitizeInput($data['availability'] ?? '');
    $message = sanitizeInput($data['message'] ?? '');
    list($fname, $lname) = preg_split("/\s/", $name, 2);

    // Insert into the database
    $sql = "INSERT INTO volunteers (name, email, phone, availability, message) VALUES (:name, :email, :phone, :availability, :message)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':availability' => $availability,
        ':message' => $message
    ]);
    
    $enc = ["first_name"=>rawurlencode($fname), "last_name"=>rawurlencode($lname), "email"=>rawurlencode($email)];
    $msg = file_get_contents("https://thegivehub.com/email/?subject=Welcome%20to%20The%20Give%20Hub.&first_name={$enc['first_name']}&last_name={$enc['last_name']}&to={$email}&url=https%3A%2F%2Fthegivehub.com%2Femail%2Fvolunteer.html");
    
    $response['success'] = true;
    $response['message'] = "We have sent an email to {$email}.\n\nThe message is from The Give Hub Support.\n\nFollow the instructions in the email to complete your volunteer profile.";

    return $response;
}

?>
