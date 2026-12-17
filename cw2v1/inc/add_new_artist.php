<?php
//---Include required files
require_once "open.php";
require_once "functions.php";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

//---Check for connection errors
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

//---Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get input values from the form
    $artist_name = $_POST["artist_name"] ?? '';
    $artist_bio = $_POST["artist_bio"] ?? '';
    $artist_facebook = $_POST["artist_facebook"] ?? '';
    $artist_twitter = $_POST["artist_twitter"] ?? '';
    $artist_instagram = $_POST["artist_instagram"] ?? '';
    
    //---Check if the artist already exists
    $stmt_check_artist = $conn->prepare("SELECT * FROM artist WHERE artist_name = ?");
    
    //---Check if the prepared statement is valid
    if ($stmt_check_artist === false) {
        die("Error preparing statement: " . $conn->error);
    }
    
    //--Bind the input value to the prepared statement
    $stmt_check_artist->bind_param("s", $artist_name);
    
    //---Execute the prepared statement and store the result
    $stmt_check_artist->execute();
    $result = $stmt_check_artist->get_result();
    
    //---If the artist already exists, display an error message and ask the user to go back to the start
    if ($result->num_rows > 0) {
        echo "<script>
                function showErrorAndGoBack() {
                    alert('Error: Artist already exists.');
                    window.location.href = '/cw2v1/admin_form.php';
                }
                showErrorAndGoBack();
              </script>";
        exit;
    }
    
    
    //---Check if an image file is uploaded
    if (isset($_FILES["image_url"]) && $_FILES["image_url"]["error"] == 0) {
        // Set the maximum allowed file size
        $max_file_size = 2 * 1024 * 1024;
        
        //---Check if the file size is within the allowed limit
        if ($_FILES["image_url"]["size"] > $max_file_size) {
            die("Error: File size too large. Maximum file size is " . ($max_file_size / 1024) . " KB.");
        }
        
        //---Set the target directory and file path for the uploaded image
        $target_dir = $_SERVER['DOCUMENT_ROOT'] . "/CW2v1/image";
        $target_file = $target_dir . "/" . basename($_FILES["image_url"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        //---Move the uploaded file to the target directory
        if (!move_uploaded_file($_FILES["image_url"]["tmp_name"], $target_file)) {
            die("Error uploading image file.");
        }
        
        //---Set the image URL
        $image_url = "/CW2v1/image/" . basename($_FILES["image_url"]["name"]);
        
        //---Prepare the SQL statement to insert the artist into the database
        $stmt_artist = $conn->prepare("INSERT INTO artist (artist_name, bio, facebook, twitter, instagram, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        
        //---Check if the prepared statement is valid
        if ($stmt_artist === false) {
            die("Error preparing statement: " . $conn->error);
        }
        
        //---Bind the input values to the prepared statement
        $stmt_artist->bind_param("ssssss", $artist_name, $artist_bio, $artist_facebook, $artist_twitter, $artist_instagram,        $image_url);
        
        //---Execute the prepared statement and check for errors
        if (!$stmt_artist->execute()) {
            die("Error inserting new artist: " . $stmt_artist->error);
        }
        
        //---Create a success message
        $success_message = "New artist created successfully with ID: " . $conn->insert_id;
        //---Display the success message
        display_success_message($success_message);
        
    } else {
        //---Display an error message if no image file was uploaded
        die("No image file uploaded.");
    }
}

//---Close the database connection
$conn->close();
