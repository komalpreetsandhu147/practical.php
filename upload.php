<?php
if ($_SERVER["REQUEST_METHOD"]=="POST"){
    $file = $_FILES["image"];
    $name=$file["name"];
    $tmp=$file["tmp_name"];
    if(move_uploaded_file($tmp,"uploads/".$name)){
        echo"image uploaded sucessfully";

    }
    else{
        echo"image upload failed";
    }
}
?>
<form method = "post" enctype="multipart/form-data">
    select image : <input type ="file" name = "image"><br><br>
  
    <input type ="submit" value = "UPLOAD">
</form>
