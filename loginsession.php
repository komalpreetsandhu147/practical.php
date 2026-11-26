
<?php
session_start();

if(isset($_POST['login']))
{
    $username = $_POST['username'];
    $password = $_POST['password'];

    if($username == "admin" && $password == "1234")
    {
        $_SESSION['user'] = $username;
    }
    else
    {
        echo "Invalid Username or Password!";
    }
}

if(isset($_SESSION['user']))
{
    echo "<h2>Welcome " . $_SESSION['user'] . "</h2>";
    echo "<a href='logout.php'>Logout</a>";
}
else
{
?>

<h2>Login Form</h2>

<form method="post">
    Username:
    <input type="text" name="username" required><br><br>

    Password:
    <input type="password" name="password" required><br><br>

    <input type="submit" name="login" value="Login">
</form>

<?php
}
?>
