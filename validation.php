<?php
if($_SERVER["REQUEST_METHOD"]=="POST"){
    $email= $_POST["email"];
    $mobile= $_POST["mobile"];
    if (filter_var($email,FILTER_VALIDATE_EMAIL)){
        echo valid email "<br>";
    }
        else {
            echo INVALID EMAIL "<br>";
        }
            if(preg_match("/^[0-9]{10}$/", $mobile)){
            echo "valid mobile number";
            }
}
?>
<form method = "post">
    email:<input type="text" name="email"><br><br>
    mobile:<input type="text"name="mobile"><br><br>
    <input type = "submit" value = "VALIDATE">
</form>
