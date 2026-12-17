<?php
//---Start the session
session_start();

include "open.php";

//---Check if the user is logged in, if not, redirect to the login page
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

//---Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    //---Connect to the database
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    //--Check for connection errors
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    //---Get the new username and password from the POST data
    $new_username = $_POST["new_username"];
    $new_password = $_POST["new_password"];
    
    //---Get the current logged-in admin's username
    $admin_username = $_SESSION['username'];
    
    //---Prepare the SQL query to update the admin's username and password
    $stmt = $conn->prepare("UPDATE admin SET username = ?, password = ? WHERE username = ?");
    $stmt->bind_param("sss", $new_username, $new_password, $admin_username);
    
    //---Execute the query and check for errors
    if ($stmt->execute()) {
        //---Update the session username with the new username
        $_SESSION['username'] = $new_username;
        
        //---Display a success message and redirect to the admin_form page
        $success_message = "User information updated successfully!";
        echo "<script type='text/javascript'>alert('$success_message');</script>";
        echo "<script type='text/javascript'>window.location.href = '/cw2v1/admin_form.php';</script>";
    } else {
        //---Display an error message
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
    
    //---Close the prepared statement and the database connection
    $stmt->close();
    mysqli_close($conn);
}
?>