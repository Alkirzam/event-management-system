<?php
//---Start the session
session_start();
include "open.php";

//---Check if the user is logged in, otherwise redirect to login page
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

//--Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    //---Connect to the database
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    //---Check for connection errors
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    //--Get the new admin's username and password from the form
    $new_username = $_POST["new_username"];
    $new_password = $_POST["new_password"];
    
    //--Prepare the SQL query to insert the new admin into the database
    $stmt = $conn->prepare("INSERT INTO admin (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $new_username, $new_password);
    
    //---Execute the SQL query and check for success
    if ($stmt->execute()) {
        $success_message = "New admin added successfully!";
        echo "<script type='text/javascript'>alert('$success_message');</script>";
        echo "<script type='text/javascript'>window.location.href = '/cw2v1/admin_form.php';</script>";
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
    
    //--Close the prepared statement and the database connection
    $stmt->close();
    mysqli_close($conn);
}
?>
