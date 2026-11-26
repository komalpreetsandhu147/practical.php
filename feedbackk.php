<html>
<body>

<h2>Feedback Form</h2>

<form method="post">
    Name: <input type="text" name="name" required><br><br>

    Feedback: <textarea name="feedback" required></textarea><br><br>

    <input type="submit" name="submit" value="Submit">
</form>

<?php

if(isset($_POST['submit']))
{
    $name = $_POST['name'];
    $feedback = $_POST['feedback'];

    $file = fopen("feedback.txt", "a");

    fwrite($file, "Name: $name\n");
    fwrite($file, "Feedback: $feedback\n");
    fwrite($file, "----------------\n");

    fclose($file);

    echo "Feedback Submitted Successfully!";
}

?>

</body>
</html>
