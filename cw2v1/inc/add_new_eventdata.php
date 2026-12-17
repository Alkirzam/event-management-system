<?php
//---Include required functions file
include "./inc/functions.php";

//--Connect to the database
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

//---Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //---Prepare the data array for the new event
    $data = [
        'event_name' => $_POST['description'],
        'event_date' => date("Y-m-d", strtotime($_POST['date'])),
        'event_start_time' => $_POST['start_time'],
        'event_end_time' => $_POST['end_time'],
        'event_category_name' => $_POST['type'],
        'event_capacity' => $_POST['capacity'],
        'event_entrance_fee' => $_POST['entrance_fee'],
        'artist_id' => $_POST['artist_id'],
    ];
    
    //---Call the add_new_event function to insert the new event into the database
    $result = add_new_event($conn, $data);
    
    //---Check if the event was created successfully
    if ($result !== false) {
        //--Display a success message and redirect to the admin_form page
        echo "<script type='text/javascript'>alert('$result');</script>";
        echo "<script type='text/javascript'>window.location.href = '/cw2v1/admin_form.php';</script>";
    } else {
        //---Display an error message
        echo "<script type='text/javascript'>alert('Error: Failed to create a new event.');</script>";
    }
}
?>
