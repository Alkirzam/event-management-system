

<?php

require_once "open.php";

//---Database connection
function connectDB() {
    global $db_host, $db_user, $db_pass, $db_name;
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}


//---Function to display success message

function display_success_message(string $message): void
{
    echo "<script type='text/javascript'>alert('$message');</script>";
    echo "<script type='text/javascript'>window.location.href = '/cw2v1/admin_form.php';</script>";
    exit();
}


//---Function to retrieve a single artist record from the database based on their ID
function get_artist($conn, $artist_id) {
    //---SQL query to select an artist record by their ID
    $query = "SELECT * FROM artist WHERE id=?";
    
    //---Prepare the SQL statement
    $stmt = $conn->prepare($query);
    
    //---Bind the artist ID parameter to the statement
    $stmt->bind_param("i", $artist_id);
    
    //---Execute the SQL statement
    $stmt->execute();
    
    //---Get the result of the query
    $result = $stmt->get_result();
    
    //---Close the prepared statement
    $stmt->close();
    
    //---Return the fetched artist record as an associative array
    return $result->fetch_assoc();
}

//---Function to retrieve all artist records from the database
function get_all_artists($conn) {
    //---SQL query to select all artist records
    $query = "SELECT * FROM artist";
    
    //---Prepare the SQL statement
    $stmt = $conn->prepare($query);
    
    //---Execute the SQL statement
    $stmt->execute();
    
    //---Get the result of the query
    $result = $stmt->get_result();
    
    //---Close the prepared statement
    $stmt->close();
    
    //---Initialize an empty array to store the artist records
    $artists = [];
    
    //---Fetch all artist records and add them to the $artists array
    while ($row = $result->fetch_assoc()) {
        $artists[] = $row;
    }
    
    //---Return the array of artist records
    return $artists;
}


//---Update artist
function update_artist($conn, $artist_data) {
    $artist_id = $artist_data['artist_id'];
    $artist_name = $artist_data['artist_name'];
    $artist_bio = $artist_data['bio'];
    $artist_facebook = $artist_data['facebook'];
    $artist_twitter = $artist_data['twitter'];
    $artist_instagram = $artist_data['instagram'];
    
    
    //---Handle the image upload
    if (isset($artist_data['image_url']) && $artist_data['image_url']['error'] == 0) {
        $max_file_size = 2 * 1024 * 1024;
        if ($artist_data["image_url"]["size"] > $max_file_size) {
            echo "Error: File size too large. Maximum file size is " . ($max_file_size / 1024) . " KB.";
            exit();
        }
        
        $target_dir = $_SERVER['DOCUMENT_ROOT'] . "/CW2v1/image";
        $target_file = $target_dir . "/" . basename($artist_data["image_url"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        if (move_uploaded_file($artist_data["image_url"]["tmp_name"], $target_file)) {
            $image_url = "/CW2v1/image/" . basename($artist_data["image_url"]["name"]);
            echo "Image URL: " . $image_url;
        } else {
            echo "Error uploading image file.";
            exit();
        }
    } else {
        echo "No image file uploaded.";
        exit();
    }
    
    $stmt_update_artist = $conn->prepare("UPDATE artist SET artist_name=?, bio=?, 
                            facebook=?, twitter=?, instagram=?, image_url=? WHERE id=?");
    $stmt_update_artist->bind_param("ssssssi", $artist_name, $artist_bio, $artist_facebook,
        $artist_twitter, $artist_instagram, $image_url, $artist_id);
    
    if (!$stmt_update_artist->execute()) {
        echo "Error updating artist: " . $stmt_update_artist->error;
        $conn->rollback();
        exit();
    }
    
    //---Commit the changes and close the statement
    $conn->commit();
    $stmt_update_artist->close();
    
    
    
    //---Display a success message
    $success_message = "Artist updated successfully.";
    echo "<script type='text/javascript'>alert('$success_message');</script>";
    echo "<script type='text/javascript'>window.location.href = '/cw2v1/admin_form.php';</script>";
    exit();
}



//-- Add new Event and chcking if there event exists same time and date and checks if an event with the same date and time already exists.
function event_exists(mysqli $conn, array $data): bool {
    
    //---Add 1 hour to the event start time
    $start_time_plus_one_hour = date("H:i:s", strtotime("+1 hour", strtotime($data['event_start_time'])));
    
    //--Subtract 1 hour from the event end time
    $end_time_minus_one_hour = date("H:i:s", strtotime("-1 hour", strtotime($data['event_end_time'])));
    
    //---SQL query to check for events with the same date and time
    $sql = "SELECT * FROM event WHERE date = ? AND
            ((start_time BETWEEN ? AND ?) OR
             (end_time BETWEEN ? AND ?) OR
             (? BETWEEN start_time AND end_time) OR
             (? BETWEEN start_time AND end_time))";
    
    
    //---Prepare the SQL statement
    $stmt = $conn->prepare($sql);
    
    //---Bind the parameters to the SQL statement
    $stmt->bind_param("sssssss", $data['event_date'], $end_time_minus_one_hour, $data['event_start_time'], $data['event_end_time'], $start_time_plus_one_hour, $data['event_start_time'], $data['event_end_time']);
   
    //---Execute the SQL statement
    $stmt->execute();
    
    //---Get the result of the SQL statement
    $result = $stmt->get_result();
    
    //---Return True if any events with the same date and time are found, False otherwise
    return $result->num_rows > 0;
}



//--Function to add a new event into the database
function add_new_event(mysqli $conn, array $data): string|false {
    //--Check if an event with the same date and time already exists
    if (event_exists($conn, $data)) {
        return "Error: Event with the same date and time already exists.";
    }
    
    //---Create the category description
    $category_description =  "{$data['event_name']}. {$data['category_description']}";
    
    //--Prepare the SQL query to insert a new category
    $category_insert_query = "INSERT INTO category (type, description) VALUES (?, ?)";
    $category_insert_stmt = $conn->prepare($category_insert_query);
    
    //---Check if the statement preparation was successful
    if (!$category_insert_stmt) {
        echo "Prepare failed: ({$conn->errno}) {$conn->error}";
        return false;
    }
    
    //---Bind the parameters for the category insert query
    $category_insert_stmt->bind_param("ss", $data['event_category_name'], $category_description);
    
    //--Execute the category insert query and check for success
    if (!$category_insert_stmt->execute()) {
        echo "Category execute failed: ({$category_insert_stmt->errno}) {$category_insert_stmt->error}";
        return false;
    }
    
    //---Retrieve the ID of the new created category
    $event_category_id = $conn->insert_id;
    
    //--Prepare the SQL query to insert a new event
    $query = "INSERT INTO event (date, start_time, end_time, artist_id, event_category,
                max_capacity, entrance_fee) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    
    //---Check if the statement preparation was successful
    if (!$stmt) {
        echo "Prepare failed: ({$conn->errno}) {$conn->error}";
        return false;
    }
    
    //--Bind the parameters for the event insert query
    $stmt->bind_param("sssiidd", $data['event_date'], $data['event_start_time'],
    $data['event_end_time'], $data['artist_id'], $event_category_id,
    $data['event_capacity'], $data['event_entrance_fee']);
    
    //--Execute the event insert query and check for success
    if (!$stmt->execute()) {
        echo "Event execute failed: ({$stmt->errno}) {$stmt->error}";
        return false;
    }
    
    //---Return a success message if the new event was created successfully
    return "New event created successfully.";
}






//-- Get the artists for the index pgae --//
function get_artis(PDO $conn): array {
    $artists = [];
    $query = "SELECT id, artist_name, image_url FROM artist ORDER BY RAND() LIMIT 3";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($result as $row) {
        $artists[] = $row;
    }
    
    return $artists;
}



//-- Selecting the artists for the new event--//
function get_artists($conn) {
    $artists = [];
    $query = "SELECT id, artist_name FROM artist";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    while ($row = $result->fetch_assoc()) {
        $artists[] = $row;
    }
    return $artists;
}




function get_events(mysqli $conn): mysqli_result|false {
    $query = "SELECT e.date, e.start_time, e.end_time, c.description, e.artist_id, e.max_capacity,
                 e.entrance_fee FROM event e INNER JOIN category c ON e.event_category = c.id;";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        echo "Prepare failed: ({$conn->errno}) {$conn->error}";
        return false;
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    
    return $result;
}




//---Function to update an existing event in the database--//
function update_event($conn, $old_event_date, $old_event_start_time, $new_event_date = null,
$new_event_start_time = null, $event_end_time = null, $artist_id = null, $event_name = null,
$event_capacity = null, $event_entrance_fee = null, $category_description = null) {
    
    //--Initialize the SQL query for updating the event
    $query = "UPDATE event SET ";
    // Create arrays to hold the parameters and their values
    $params = [];
    $param_values = [];
    
    //--Check if a new event date is provided, and add it to the query
    if ($new_event_date) {
        $query .= "date = ?, "; $params[] = "s"; $param_values[] = &$new_event_date;
    }
    
    //---Check if a new event start time is provided, and add it to the query
    if ($new_event_start_time) {
        $query .= "start_time = ?, "; $params[] = "s"; $param_values[] = &$new_event_start_time;
    }
    
    //--Check if a new event end time is provided, and add it to the query
    if ($event_end_time) {
        $query .= "end_time = ?, "; $params[] = "s"; $param_values[] = &$event_end_time;
    }
    
    //---Check if a new artist ID is provided, and add it to the query
    if ($artist_id) {
        $query .= "artist_id = ?, ";  $params[] = "i"; $param_values[] = &$artist_id;
    }
    
    //---Check if a new event capacity is provided, and add it to the query
    if ($event_capacity) {
        $query .= "max_capacity = ?, "; $params[] = "i"; $param_values[] = &$event_capacity;
    }
    
    //--Check if a new entrance fee is provided, and add it to the query
    if ($event_entrance_fee) {
        $query .= "entrance_fee = ?, "; $params[] = "s"; $param_values[] = &$event_entrance_fee;
    }
    
    //---Check if a new category description is provided, and add it to the query
    if ($category_description) {
        $event_name =  $event_name;
        $category_insert_query = "INSERT INTO category (type, description) VALUES (?, ?)";
        $category_insert_stmt = $conn->prepare($category_insert_query);
        $category_insert_stmt->bind_param("ss", $category_description, $event_name);
        $category_insert_stmt->execute();
        $event_category_id = $category_insert_stmt->insert_id;
        
        $query .= "event_category = ?, ";
        $params[] = "i";
        $param_values[] = &$event_category_id;
    }


    
    //---Remove the comma and space from the query
    $query = rtrim($query, ', ');
    
    //---Add the WHERE clause to the query
    $query .= " WHERE date = ? AND start_time = ?";
    
    //---Define the parameter types and values for the WHERE clause
    $params[] = "ss";
    $param_values[] = &$old_event_date;
    $param_values[] = &$old_event_start_time;
    
    //--Prepare the SQL statement
    $stmt = $conn->prepare($query);
    
    //--Combine the parameter types and bind the parameter values
    $types = implode('', $params);
    $stmt->bind_param($types, ...$param_values);
    
    //--Execute the SQL statement
    $stmt->execute();
    
    //--Check for errors in the SQL execution and display them if any
    if ($stmt->error) {
        die('Error executing query: ' . $stmt->error);
    }
    
    //--Close the prepared statement and commit the changes to the database
    $stmt->close();
    $conn->commit();
    

}



//--Display the Upcoming and past Events for the index, upcoming , past events page
function displayEvents(string $query, string $db_host, string $db_name, string $db_user,
    string $db_pass, string $section_title, string $artist_name, string $order_class, ?int $artist_id = null): void {
        $conn = new PDO(
            dsn: "mysql:host=$db_host;dbname=$db_name",
            username: $db_user,
            password: $db_pass
            );
        $stmt = $conn->prepare($query);
        
        if ($artist_id !== null) {
            $stmt->bindParam(':artist_id', $artist_id, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        

        try {
            
        //---Loop for events
        foreach ($result as $row) {
            $artist_name = $row['artist_name'];
            $uk_date = date('d/m/Y', strtotime($row['date']));
            
            //--Display the events
            echo '<div class="container">';
            echo '<hr class="featurette-divider">';
            echo '<div class="row featurette">';
            echo '<div class="col-md-7">';
            echo '<div class="featurette-heading"><h1>' . $section_title . '<br>' .' ' . $artist_name .'</h1><span class="text-muted"></span></div>';
            echo '<div class="lead"></div>';
            echo '</div>';
            echo '</div>';
            echo '<div class="row featurette">';
            echo '<div class="col-md-7 ' . $order_class . '">';
            echo '<form method="GET" class="mb-3 w-50">';
            echo '<div class="input-group">';
            echo '<select name="sort_by" id="sort_by" class="form-select bg-dark text-white border-0">';
            echo '<optgroup label="Sort by">';
            echo '<option value="a.artist_name">All</option>';
            echo '<option value="e.date">Date</option>';
            echo '<option value="e.start_time">Time</option>';
            echo '</optgroup>';
            echo '<optgroup label="Category">';
            echo '<option value="">All</option>';
            echo '<option value="music">Music</option>';
            echo '<option value="poetry">Poetry</option>';
            echo '<option value="comedy">Comedy</option>';
            echo '</optgroup>';
            echo '<optgroup label="Artist">';
            echo '<option value="">All</option>';
            $query = "SELECT DISTINCT artist_name FROM artist ORDER BY artist_name";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($result as $artist) {
                $selected = $artist_name === $artist['artist_name'] ? 'selected' : '';
                echo '<option value="' . $artist['artist_name'] . '" ' . $selected . '>' . $artist['artist_name'] . '</option>';
            }
            echo '</optgroup>';
            echo '</select>';
            echo '<div class="d-grid gap-2 p-1">';
            echo '<input type="submit" value="Sort" class="btn btn-outline-light">';
            echo '</div>';
            echo '</div>';
            echo '</form>';
            echo '<h2 class="card-title"><strong>' .$row['description']. '</strong></h2>';
            echo '<br>';
            echo '<a href="artist_events.php?artist_id=' . $row['artist_id'] . '&date=' . $row['date'] . '&start_time=' . $row['start_time'] . '">';
            echo '<img src="' . $row['image_url'] . '" alt="' . $row['artist_name'] . ' - Event Image" class="featurette-image img-fluid mx-auto" style="width: 50%; max-width: 250px;">';
            echo '</a>';
            echo '<div class="my-3">';
            echo '<h3>Social media </h3>';
            echo '<a href="' . $row['facebook'] . '" class="btn btn-primary btn-fit facebook mr-3"><i class="fa fa-facebook"></i></a>';
            echo '<a href="' . $row['twitter'] . '" class="btn btn-primary btn-fit twitter mr-3"><i class="fa fa-twitter"></i></a>';
            echo '<a href="' . $row['instagram'] . '" class="btn btn-primary btn-fit instagram mr-3"><i class="fa fa-instagram"></i></a>';
            echo '</div>';
            echo '</div>';
            echo '<div class="col-md-5 my-3">';
            echo '<br><br><br>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>Artist Name:</strong> ' . $row['artist_name'] . '</p>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>Category:</strong> ' . $row['category'] . '</p>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>Entrance Fee:</strong> ' . $row['entrance_fee'] . '</p>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>Max Capacity:</strong> ' . $row['max_capacity'] . '</p>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>Event Date:</strong> ' . $uk_date . '</p>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>Start Time:</strong> ' . $row['start_time'] . ' - <strong>End Time:</strong> ' . $row['end_time'] . '</p>';
            echo '<p class="card-text" style="word-wrap: break-word;"><strong>BIO:</strong>' . $row['bio'] . '</p>';
            echo '</div>';
            echo '</div>';
            echo '<hr class="featurette-divider">';
            echo '</div>';
            
        }
        
        $conn = null;
}

catch (PDOException $e) {
    
    header('Location: err500.php');
    
    exit;
    
}


    }



    
    //--Display the Events for the selected Artist
    function displayArtistEvents(string $query, string $db_host, string $db_name, string $db_user,
        string $db_pass, string $artist_name, ?int $artist_id = null): void {
            $conn = new PDO(
                dsn: "mysql:host=$db_host;dbname=$db_name",
                username: $db_user,
                password: $db_pass
                );
            $stmt = $conn->prepare($query);
            
            if ($artist_id !== null) {
                $stmt->bindParam(':artist_id', $artist_id, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            //---Loop for events
            foreach ($result as $row) {
                $artist_name = $row['artist_name'];
                $uk_date = date('d/m/Y', strtotime($row['date']));
                
                //--Display the events
                echo '<div class="container">';
                echo '<hr class="featurette-divider">';
                echo '<div class="row featurette">';
                echo '<div class="col-md-7">';
                echo '<div class="featurette-heading"><h1> ' . $artist_name .'</h1><span class="text-muted"></span></div>';
                echo '<div class="lead"></div>';
                echo '</div>';
                echo '</div>';
                echo '<div class="row featurette">';
                echo '<div class="col-md-7">';
                
                echo '<h2 class="card-title"><strong>' .$row['description']. '</strong></h2>';
                echo '<br>';
                echo '<img src="' . $row['image_url'] . '" alt="' . $row['artist_name'] . ' - Event Image" class="featurette-image img-fluid mx-auto" style="width: 50%; max-width: 250px;">';
                echo '<div class="my-3">';
                echo '<h3>Social media </h3>';
                echo '<a href="' . $row['facebook'] . '" class="btn btn-primary btn-fit facebook mr-3"><i class="fa fa-facebook"></i></a>';
                echo '<a href="' . $row['twitter'] . '" class="btn btn-primary btn-fit twitter mr-3"><i class="fa fa-twitter"></i></a>';
                echo '<a href="' . $row['instagram'] . '" class="btn btn-primary btn-fit instagram mr-3"><i class="fa fa-instagram"></i></a>';
                echo '</div>';
                echo '</div>';
                echo '<div class="col-md-5 my-3">';
                echo '<br><br><br>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong>Artist Name:</strong> ' . $row['artist_name'] . '</p>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong>Category:</strong> ' . $row['category'] . '</p>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong>Entrance Fee:</strong> ' . $row['entrance_fee'] . '</p>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong>Max Capacity:</strong> ' . $row['max_capacity'] . '</p>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong>Event Date:</strong> ' . $uk_date . '</p>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong Start Time:</strong> ' . $row['start_time'] . ' - <strong>End Time:</strong> ' . $row['end_time'] . '</p>';
                echo '<p class="card-text" style="word-wrap: break-word;"><strong>BIO:</strong>' . $row['bio'] . '</p>';
                echo '</div>';
                echo '</div>';
                echo '<hr class="featurette-divider">';
                echo '</div>';
            }
            
            $conn = null;
    }

