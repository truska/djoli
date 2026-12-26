<?php
// Base URL for assets
$baseURL = "https://dj-oli.co.uk";

// Background image placeholder (replace this URL with your sourced image)
//$backgroundImage = "https://dj-oli.co.uk/filestore/files/xmas/santa-dj-ing-wheelchair-1.webp";

// Jingle sound (replace with your sourced audio file)
$jingleSound = "https://dj-oli.co.uk/filestore/files/xmas/jinglebells.mp3";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Happy Christmas!</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Styles -->
    <style>
        body {
            background: url('<?= $backgroundImage ?>') no-repeat center center fixed;
            color: #fff;
            font-family: 'Comic Sans MS', cursive;
            text-align: center;
            overflow: hidden;

            animation: changeBackground 30s infinite; 
          /*  animation: fadeIn 3s ease-in-out forwards; */
            background-size: cover;
            background-repeat: no-repeat;
            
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
        h3 {
            font-size: 2rem;
            margin-top: 8vh;
            animation: bounceIn 2s ease-in-out;
        }
        .blinking-text {
            animation: blink 1s infinite; /* Apply the animation */
            color:yellow;
        }

        p {
            font-size: 2rem;
            margin-top: 20px;
            color: #f8f9fa;
        }

        .celebration-prompt {
            text-align: center;
            padding: 20px;
        }

        /* Animation for the main title */
        @keyframes bounceIn {
            0% { transform: scale(0); opacity: 0; }
            50% { transform: scale(1.2); opacity: 1; }
            100% { transform: scale(1); }
        }
        @keyframes blink {
            0% { opacity: 1; }   /* Fully visible */
            50% { opacity: 0; }  /* Invisible */
            100% { opacity: 1; } /* Back to visible */
        }
        @keyframes changeBackground {
            0% { background-image: url('https://dj-oli.co.uk/filestore/files/xmas/santa-dj-ing-wheelchair-1.webp'); }
            30% { background-image: url('https://dj-oli.co.uk/filestore/files/xmas/santa-dj-ing-1.webp'); }
            60% { background-image: url('https://dj-oli.co.uk/filestore/files/xmas/santa-dj-ing-wheelchair-2.webp'); }
            100% { background-image: url('https://dj-oli.co.uk/filestore/files/xmas/djo-and-mum.jpg'); }
        }
        @keyframes fadeIn {
            0% { opacity: 0; }   /* Start transparent */
            100% { opacity: 1; } /* Fully visible */
        }
        .footer-text {
            position: absolute;
            bottom: 20px;
            width: 100%;
            font-size: 1.2rem;
        }
        .text-shadow {
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7); /* Black shadow */
            font-weight: bold;
            text-align: center;
        }
        .text-overlay {
            background: rgba(0, 0, 0, 0.3); /* Semi-transparent black */
            padding: 20px;
            border-radius: 10px;
            display: inline-block; /* Shrink to text size */
            text-align: center;
            color: white;
}
    </style>
</head>
<body>
    
    


    <!-- Main Content -->
    <div class="container">
        <div class="text-overlay">
            <h1 class="fw-bold text-shadow">🎄 Happy Christmas 🎅</h1>
            <h2 class="text-shadow">Love from Uncle David and Auntie Julie</h2>
            <p class="text-shadow">Your website domain has been renewed and<br>there is a wee gift in your Bank account...</p>
                <!-- Fallback Interaction Message -->

            <div id="celebration-prompt"  class="celebration-prompt blinking-text" style="text-align: center; margin-top: -10vh;">
                <h3>🎉 Click here to celebrate with us! 🎶</h3>
                <button id="play-sound" class="btn btn-warning btn-lg">Play Jingle</button>
            </div>
        </div>
    </div>


    <!-- Audio Element -->
    <audio id="jingle-audio" preload="auto">
        <source src="https://dj-oli.co.uk/filestore/files/xmas/jinglebells.mp3" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>


    <!-- JavaScript to Handle Autoplay -->
    <script>
        const audio = document.getElementById('jingle-audio');
        const clickMessage = document.getElementById('click-message');
        const promptDiv = document.getElementById("celebration-prompt");

        function playJingle() {
            audio.play().then(() => {
                console.log("Jingle is playing!");
                promptDiv.style.display = "none";
                clickMessage.style.display = "none"; // Hide the message
            }).catch(error => {
                console.log("Playback failed:", error);
            });
        }

        // Add user interaction listener
        document.body.addEventListener('click', playJingle, { once: true });
    </script>


    <!-- Footer Text -->
    <div class="footer-text text-shadow">
        <p class="text-shadow" style="color:yellow;text-shadow: 2px 2px 5px black;">🎁 Thanks for playing the Christmas Quiz! 🎁</p>
    </div>




</body>
</html>
