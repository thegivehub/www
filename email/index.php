<?php

$in = $_REQUEST;

if (!preg_match("/thegivehub.com/", $_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    file_put_contents("../../logs/blocked.log", json_encode($_SERVER), FILE_APPEND);
    print "Back off";
}

if (!isset($in['to']) || !isset($in['url'])) {
    print "<h2>Error: missing required params 'to' &amp; 'url'</h2>";
    exit;
}

if (isset($in['s'])) $in['subject'] = $in['s'];
$in['from'] = "The Give Hub Support <support@thegivehub.com>";
if (!isset($in['email'])) $in['email'] = $in['to'];

if (isset($in['url'])) {
    $cmd = "./htmlmail.sh -f '{$in['from']}' -t '{$in['to']}' -s '{$in['subject']}' {$in['url']}";
    file_put_contents("tmp/htmlmail.log", $cmd."\n", FILE_APPEND);
    $results = `./htmlmail.sh -f '{$in['from']}' -t '{$in['to']}' -s '{$in['subject']}' {$in['url']}`;
   
    $msg = preg_replace_callback("/\%\%([^%]*)\%\%/", function($m) {
        global $in;
        if (isset($in[$m[1]])) {
            return $in[$m[1]];
        } else {
            return "";
        } 
    }, $results);
    $uid = uniqid();
    file_put_contents("tmp/$uid", $msg);
    $exe = `cat tmp/$uid | /usr/sbin/exim -t`;

    print "{$in['url']} emailed to {$in['to']}";
}

