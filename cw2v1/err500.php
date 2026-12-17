<?php
$pageTitle = "500 Internal Server Error";
ob_start();
include "./inc/open.php";
?>


    <div class="container my-5">
        <h1 class="text-danger">500 Internal Server Error</h1>
        <p>Sorry, the server encountered an error and was unable to complete your request.</p>
       <strong> To resolve this issue, execute the cw1.dump file to create the tables and insert the data  to populate  with the necessary data.</strong>
        
    </div>
    
    
<?php 


$content = ob_get_clean();

include "./inc/matser_page.php";
?>