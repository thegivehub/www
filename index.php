<?php

//  [HTTP_ACCEPT_LANGUAGE] => en-US,en;q=0.9,es;q=0.8
/*  
 *         en-US,en
 *         q=0.9
 *         es
 *         q=0.8
 *       
 */   
$default_lang = "en";
$mylanguage = "";
$out = [];
$outlang = 'en';
if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
    $langs = preg_split("/[;,]/", $_SERVER['HTTP_ACCEPT_LANGUAGE']);
    $cnt = count($langs);
    $default = preg_replace("/\-.*/", '', $langs[0]);
    for ($i=1; $i<$cnt; $i+=2) {
        $multilang = $langs[$i];
        $opts = preg_split("/\,/", $multilang);

        if (count($opts) > 1) {
            foreach ($opts as $l) {
                if ($l=="en") {
                    $mylanguage = "en";

                }
            }
        } else { 
            $mylanguage = $multilang;
        }
        $weight = preg_replace("/^\D*/", '', $langs[$i+1]);
        $out[$mylanguage] = $weight;
    }
    
    arsort($out, SORT_NUMERIC);

    $keys = array_keys($out);
    $outlang = $keys[0];

    if (($default == 'es') || ($keys[0] == 'es')) {
        $outlang = 'es';
    } else {
        $outlang = 'en';
    }
}
header("Location: /$outlang/index.html");
?>
