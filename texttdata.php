
<?php

echo "<h2>Error Handling</h2>";

$a = 10;
$b = 0;

if ($b == 0) {
    echo "Error: Cannot divide by zero";
}
else {
    echo "Result: " . ($a / $b);
}

?>
