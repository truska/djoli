<?php
// Include database connection
require __DIR__ . '/../../private/bootstrap.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check the database connection
$connectionStatus = DB::testConnection();
if ($connectionStatus !== "OK") {
    die("Database connection failed.");
}

// Base URL for assets
require_once __DIR__ . '/../includes/site-origin.php';
$baseURL = siteOrigin();




if (!isset($_SESSION['quiz_id'])) {
    die("No quiz ID found in session.");
}

$quizId = $_SESSION['quiz_id'];

// Get quiz ID from URL
/*
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid quiz ID.");
}
    
$quizId = (int)$_GET['id'];
*/
// Fetch quiz details
$query = "SELECT comp_title, comp_subtitle, comp_text, comp_sound, name FROM quiz WHERE id = $quizId";
$result = DB::query($query);
$quiz = ($result)->fetch(PDO::FETCH_ASSOC);
if (!$quiz) {
    die("Quiz not found.");
}

// Fetch background images
$query = "SELECT image FROM quiz_resources WHERE quizid = $quizId";
$result = DB::query($query);
$backgrounds = [];
while ($row = ($result)->fetch(PDO::FETCH_ASSOC)) {
    $imagePath = $baseURL . '/filestore/images/quiz/' . $row['image'];
    if (!empty($row['image']) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/filestore/images/quiz/' . $row['image'])) {
        $backgrounds[] = $imagePath;
    }
}
if (empty($backgrounds)) {
    $backgrounds = ["$baseURL/filestore/images/quiz/default.jpg"];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($quiz['comp_title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('<?= $backgrounds[array_rand($backgrounds)] ?>') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
            font-family: 'Comic Sans MS', cursive;
            text-align: center;
            animation: changeBackground 30s infinite;
        }
        h1 {
            font-size: 5rem;
            margin-top: 10vh;
            animation: bounceIn 2s ease-in-out;
        }
        h2 {
            font-size: 3rem;
            margin-top: 8vh;
            animation: bounceIn 2s ease-in-out;
        }
        p {
            font-size: 2rem;
            margin-top: 20px;
        }
        .blinking-text {
            animation: blink 1s infinite;
            color: yellow;
        }
        @keyframes bounceIn {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(1); }
        }
        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0; }
            100% { opacity: 1; }
        }
        .footer-text {
            position: absolute;
            bottom: 20px;
            width: 100%;
            font-size: 1.2rem;
            text-shadow: 2px 2px 5px black;
            color: yellow;
        }
    </style>
</head>
<body>
    <div class="container">
        <div>
        <h1>🎉 <?= htmlspecialchars($quiz['comp_title']) ?> 🎂</h1>
            <h2><?= htmlspecialchars($quiz['comp_subtitle']) ?></h2>
            <p><?= nl2br(htmlspecialchars($quiz['comp_text'])) ?></p>

            <div id="celebration-prompt" class="blinking-text">
                <h3>🎉 Click here to celebrate with us! 🎶</h3>
                <button id="play-sound" class="btn btn-warning btn-lg">Play Jingle</button>
            </div>
        </div>
    </div>

    <audio id="jingle-audio" preload="auto">
        <source src="<?= $baseURL . '/filestore/files/quiz/' . htmlspecialchars($quiz['comp_sound']) ?>" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>

    <script>
        const audio = document.getElementById('jingle-audio');
        const promptDiv = document.getElementById('celebration-prompt');

        function playJingle() {
            audio.play().then(() => {
                console.log("Jingle is playing!");
                promptDiv.style.display = "none";
            }).catch(error => {
                console.log("Playback failed:", error);
            });
        }

        document.getElementById('play-sound').addEventListener('click', playJingle);
    </script>

    <div class="footer-text">
        <p>🎁 Thanks for playing the <?= htmlspecialchars($quiz['name']) ?>! 🎁</p>
    </div>
</body>
</html>
