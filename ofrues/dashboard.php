<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "ofrues") {
    header("Location: ../login.php");
    exit;
}

require_once "../config/database.php";

?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paneli i Ofruesit | GjejShërbim</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f8fafc;
            color: #172033;
        }

        .provider-header {
            background: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }

        .provider-header h2 {
            margin: 0;
            color: #f97316;
        }

        .provider-header a {
            background: #f97316;
            color: white;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
        }

        .provider-content {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .provider-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.05);
        }

        .provider-card h1 {
            margin-top: 0;
        }
    </style>
</head>
<body>

<header class="provider-header">
    <h2>GjejShërbim.</h2>
    <a href="../logout.php">Dil nga llogaria</a>
</header>



</body>
</html>
