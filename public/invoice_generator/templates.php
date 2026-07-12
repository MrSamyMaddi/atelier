<?php
// Fournit un style/design aléatoire pour la facture
function get_random_design() {
    $palettes = [
        ['bg'=>'#ffffff','accent'=>'#2b6cb0','text'=>'#1a202c','muted'=>'#718096','font'=>'Arial,Helvetica,sans-serif'],
        ['bg'=>'#ffffff','accent'=>'#d69e2e','text'=>'#2d3748','muted'=>'#718096','font'=>'Georgia,serif'],
        ['bg'=>'#ffffff','accent'=>'#38a169','text'=>'#1a202c','muted'=>'#718096','font'=>'"Trebuchet MS", sans-serif'],
        ['bg'=>'#ffffff','accent'=>'#805ad5','text'=>'#1a202c','muted'=>'#718096','font'=>'"Helvetica Neue",Helvetica,Arial,sans-serif'],
    ];
    return $palettes[array_rand($palettes)];
}

function unique_invoice_id(){
    return strtoupper(substr(md5(uniqid('', true)),0,10));
}

// Convertit un montant numérique en lettres (français) avec Dinars et centimes
function number_to_words_fr($number){
    $number = number_format((float)$number, 2, '.', '');
    list($intPart, $decPart) = explode('.', $number);
    $intPart = (int)$intPart;
    $decPart = (int)$decPart;

    $units = ['','un','deux','trois','quatre','cinq','six','sept','huit','neuf','dix','onze','douze','treize','quatorze','quinze','seize'];
    $tens = ['','','vingt','trente','quarante','cinquante','soixante','soixante','quatre-vingt','quatre-vingt'];

    $convert_hundred = function($n) use (&$units, &$tens, &$convert_hundred){
        $words = '';
        if($n >= 100){
            $h = intdiv($n,100);
            if($h > 1) $words .= $units[$h] . ' ';
            $words .= 'cent';
            $n = $n % 100;
            if($n > 0) $words .= ' ';
        }
        if($n < 17){
            if($n>0) $words .= $units[$n];
        } else {
            $d = intdiv($n,10);
            $u = $n % 10;
            if($d==7 || $d==9){
                $base = $tens[$d];
                $val = 10 + $u;
                if($u==1) $words .= $base . '-onze';
                else if($val < 17) $words .= $base . '-' . $units[$val];
                else $words .= $base . '-' . $units[$val];
            } else {
                $words .= $tens[$d];
                if($u==1 && ($d==1||$d==3||$d==4||$d==5||$d==6||$d==8)==false) {
                    // handled above or special cases
                }
                if($u>0){
                    if($d==8 && $u==0) $words .= 's';
                    $sep = '-';
                    // special et
                    if($u==1 && ($d==1 || $d==7)==false && $d!=8 && $d!=9) $sep = ' et ';
                    $words .= $sep . $units[$u];
                }
            }
        }
        return $words;
    };

    $parts = [];
    if($intPart==0) $parts[] = 'zéro';
    $scale = [ '', 'mille', 'million', 'milliard' ];
    $i = 0;
    $n = $intPart;
    while($n>0){
        $chunk = $n % 1000;
        if($chunk){
            $chunkWords = $convert_hundred($chunk);
                $s = $scale[$i] ?? '';
            if($s){
                if($chunk>1 && $s!='mille') $s .= 's';
                if($s=='mille' && $chunk==1) $parts[] = $s;
                else $parts[] = trim($chunkWords . ' ' . $s);
            } else {
                $parts[] = $chunkWords;
            }
        }
        $n = intdiv($n,1000);
        $i++;
    }

    $intWords = implode(' ', array_reverse($parts));
    $intWords = trim(preg_replace('/\s+/', ' ', $intWords));

    $result = ucfirst($intWords) . ' Dinars';
    if($decPart>0){
        // centimes
        $decWords = '';
        if($decPart < 17) $decWords = ['','un','deux','trois','quatre','cinq','six','sept','huit','neuf','dix','onze','douze','treize','quatorze','quinze','seize'][$decPart];
        else {
            $decWords = $convert_hundred($decPart);
        }
        $result .= ' et ' . $decWords . ' centimes';
    }
    return $result;
}

?>
