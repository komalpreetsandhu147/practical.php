<?php
session_start();
if(!isset($_SESSION["username"])){
    header("location:login.php");
    exit();
}
echo "welcome". $_SESSION["username"];
echo "<br><br>";
echo "<a href='logout.php'>logout</a>;
?>