
<?php

session_start();

// Fshij të dhënat e sesionit
$_SESSION = [];

// Shkatërro sesionin
session_destroy();

// Kthehu te login
header("Location: index.php");
exit;

?>
