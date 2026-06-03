<?php

$in = $_REQUEST;

if (isset($in['email'])) {
    print "<h1>" . $in['email'] ." has been unsubscribed.</h1>";
}
