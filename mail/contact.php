<?php
// HONEYPOT -- dev site, not live: swallow the POST, send nothing.  /root/honeypot-check bans the IP.
if ($_SERVER['REQUEST_METHOD'] === 'POST') { http_response_code(200); exit; }
if(empty($_POST['name']) || empty($_POST['subject']) || empty($_POST['message']) || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
  http_response_code(500);
  exit();
}

$name = strip_tags(htmlspecialchars($_POST['name']));
$email = strip_tags(htmlspecialchars($_POST['email']));
$m_subject = strip_tags(htmlspecialchars($_POST['subject']));
$message = strip_tags(htmlspecialchars($_POST['message']));

$to = "cdr@netoasis.net"; // Change this email to your //
$subject = "$m_subject:  $name";
$body = "You have received a new message from your website contact form.\n\n"."Here are the details:\n\nName: $name\n\n\nEmail: $email\n\nSubject: $m_subject\n\nMessage: $message";
$header = "From: $email";
$header .= "Reply-To: $email";	

$msg = <<<EOT
To: Christopher Robison <cdr@netoasis.net>
From: The Give Hub Support <support@thegivehub.com>
Reply-To: {$name} <{$email}>
Subject: [TGH Contact] $m_subject

$body

EOT;

$msg = escapeshellarg($msg);
$cmd = "echo $msg | /usr/sbin/exim -i -t";
file_put_contents("msg.log", "\n---\n".$msg."\n---\n", FILE_APPEND);

$results = `$cmd`;

if(!$results) 
  http_response_code(500);
?>
