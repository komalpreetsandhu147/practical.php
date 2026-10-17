<?php
$str = "hello world";
$count = 0;
for ($i = 0; $i<strlen($str); $i++){
    if (in_array(strtolower($str[$i]),['a','e','i','o','u'])){
        $count++;
    }
}
echo "number of vowels =" .$count;
?>
