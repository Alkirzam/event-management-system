<?php

require_once "./inc/functions.php";

$pageTitle = "Upcoming Events";
ob_start();
$conn = connectDB();


try {
    //---Get the selected sort option
    $sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'e.date';
    if (strpos($sort_by, "music") !== false || strpos($sort_by, "poetry") !== false || strpos($sort_by, "comedy") !== false) {
        $category = $sort_by;
        $sort_by = 'e.date';
    } elseif (strpos($sort_by, ".") === false) {
        $artist_name = $sort_by;
        $sort_by = 'e.date';
    } else {
        $category = '';
        $artist_name = '';
    }
    
    //---query to display Upcoming events
    $query = "SELECT a.id as artist_id, a.artist_name, a.bio, a.facebook, a.instagram,
              a.twitter, a.image_url, e.date, e.start_time, e.end_time, c.type AS category, c.description,
              e.entrance_fee, e.max_capacity FROM event e INNER JOIN artist a ON e.artist_id = a.id
              INNER JOIN category c ON e.event_category = c.id WHERE e.date >= CURDATE()";
    
    //--Apply filters if necessary
    if (!empty($category)) {
        $query .= " AND c.type = '$category'";
    }
    
    if (!empty($artist_name)) {
        $query .= " AND a.artist_name = '$artist_name'";
    }
    
    //---Apply sort option
    $query .= " ORDER BY $sort_by ASC, e.start_time ASC";
    
    //---Display Upcoming events using the displayEvents function
    displayEvents($query, $db_host, $db_name, $db_user, $db_pass, "Upcoming Events", "", "");
    
} catch (PDOException $e) {
    header('Location: err500.php');
    exit;
}

$content = ob_get_clean();
include "./inc/matser_page.php";

?>
