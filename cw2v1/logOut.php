<?php
//---Start the session
session_start();

//---Unset all session variables
session_unset();

//---Destroy the current session
session_destroy();

//---Redirect the user to the login form
header('Location: loginform.php');

//--Terminate the script execution
exit;
?>
