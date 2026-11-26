
<?php

$file = "count.txt";

$count = file_get_contents($file);

$count++;

file_put_contents($file, $count);

echo "<h2>Visitor Counter</h2>";

echo "Total Visitors: " . $count;

?>
