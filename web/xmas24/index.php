<?php
session_start();

// Base URL for assets
$baseURL = "https://dj-oli.co.uk";

// Hardcoded questions
$questions = [
    [
        "question" => "Which pop star is known for the hit song 'Shape of You'?",
        "answers" => ["Justin Bieber", "Ed Sheeran", "Taylor Swift", "Ariana Grande", "Adele"],
        "correct" => 1
    ],
    [
        "question" => "Which Christmas song begins with 'You better watch out, you better not cry'?",
        "answers" => ["Jingle Bells", "Silent Night", "Santa Claus is coming to town", "Deck the Halls", "White Christmas"],
        "correct" => 2
    ],
    [
        "question" => "In the song 'Frosty the Snowman' What brought Frosty to life?",
        "answers" => ["Magic Hat", "Scarf", "Carrot Nose", "Pair of Boots", "Piece of Holly"],
        "correct" => 0
    ],
    [
        "question" => "Which animated movie featurs the song 'Let It Go'?",
        "answers" => ["Tangled", "Moana", "Zootopia", "Frozen", "Nemo"],
        "correct" => 3
    ],
    [
        "question" => "What is DC's favourite song?",
        "answers" => ["Hello", "Dancing Queen", "Reasons to be Cheerful", "The Chain", "Bohemian Rhapsody"],
        "correct" => 4
    ]
];

// Background images for dynamic switching
$backgrounds = [
    "$baseURL/filestore/files/xmas/bg1.jpg",
    "$baseURL/filestore/files/xmas/bg2.jpg",
    "$baseURL/filestore/files/xmas/bg3.jpg"
];

// Initialize session
if (!isset($_SESSION['current_question'])) {
    $_SESSION['current_question'] = 0;
}

// Check if the quiz is complete
if ($_SESSION['current_question'] >= count($questions)) {
    header("Refresh: 5; url=completion.php");
    echo "<div id='final-animation' style='position:fixed; top:0; left:0; width:100%; height:100%; background-color:black; text-align:center; z-index:9999;'>
            <h1 style='color:white; margin-top:20%; font-size:3rem;'>🎉 Quiz Complete! 🎉</h1>
            <img src='https://dj-oli.co.uk/filestore/files/xmas/giphy.webp' width='400'>
          </div>";
    session_destroy();
    exit;
}

$currentQuestion = $questions[$_SESSION['current_question']];
$correct = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = $_POST['answer'] ?? -1;
    if ($selected == $currentQuestion['correct']) {
        $correct = true;
    } else {
        $correct = false;
    }
}

// Function to calculate non-overlapping positions
function getRandomPosition($usedPositions, $containerWidth = 90, $containerHeight = 40, $minDistance = 15) {
    do {
        $x = rand(0, $containerWidth - 10); // Confined width
        $y = rand(0, $containerHeight - 10); // Confined height

        $valid = true;
        foreach ($usedPositions as $pos) {
            $distance = sqrt(pow($x - $pos['x'], 2) + pow($y - $pos['y'], 2));
            if ($distance < $minDistance) {
                $valid = false;
                break;
            }
        }
    } while (!$valid);

    return ['x' => $x, 'y' => $y];
}

$usedPositions = []; // Initialize used positions
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oli's Christmas Quiz</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('<?= $backgrounds[$_SESSION['current_question'] % count($backgrounds)] ?>') no-repeat center center fixed;
            background-size: cover;
            color: #fff;
            text-align: center;
            font-family: 'Comic Sans MS', cursive;
        }
        .question-card {
            background: rgba(0, 0, 0, 0.7);
            padding: 30px;
            border-radius: 10px;
            margin: 50px auto;
            box-shadow: 0 0 15px rgba(255, 255, 255, 0.5);
            max-width: 700px;
        }
        .button-container {
            position: relative;
            width: 100%;
            height: 40vh; /* Confined height */
            margin: auto;
            overflow: hidden;
        }
        .btn-danger {
            position: absolute;
            transition: transform 0.3s;
        }
        .btn-danger:hover {
            transform: scale(1.2);
        }
        #overlay-animation {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            text-align: center;
            z-index: 9999;
        }
        #overlay-animation img {
            margin-top: 3%;
            width: 500px;
        }
    </style>

<script>
        function showOverlayAnimation() {
            document.getElementById('overlay-animation').style.display = 'block';
            setTimeout(() => {
                document.getElementById('overlay-animation').style.display = 'none';
            }, 3000); // Display for 3 seconds
        }
    </script>
</head>
<body onload="<?= $correct !== null ? 'showOverlayAnimation()' : '' ?>">


<div id="overlay-animation">
        <img src="<?= $correct ? 'https://dj-oli.co.uk/filestore/files/xmas/animation-christmas-1.gif' : 'https://dj-oli.co.uk/filestore/files/xmas/animation-christmas-2.gif' ?>" alt="Animation">
    </div>


    <div class="container">
        <div class="question-card">
            <h1 class="mb-4">🎄 Oli's Christmas Quiz 🎅</h1>

            <?php if ($correct === true): ?>
                <h2 class="text-success">🎉 Correct! 🎉</h2>
                
                <audio autoplay>
                    <source src="<?= $baseURL; ?>/filestore/files/xmas/406371__stormbat__mission-success.wav" type="audio/mpeg">
                </audio>
                <?php $_SESSION['current_question']++; header("Refresh: 3; url=index.php"); exit; ?>
            <?php elseif ($correct === false): ?>
                <h2 class="text-danger">❌ Whoops! Try Again! ❌</h2>
                <audio autoplay>
                    <source src="<?= $baseURL; ?>/filestore/files/xmas/648462__andreas__wrong-answer.mp3" type="audio/mpeg">
                </audio>
            <?php endif; ?>
            <h3><?= htmlspecialchars($currentQuestion['question']) ?></h3>
        </div>

        <!-- Button Container -->
        <div class="button-container">
            <form method="POST">
                <?php foreach ($currentQuestion['answers'] as $index => $answer): ?>
                    <?php 
                        $position = getRandomPosition($usedPositions);
                        $usedPositions[] = $position;
                    ?>
                    <button type="submit" name="answer" value="<?= $index ?>" 
                            class="btn btn-danger btn-lg"
                            style="left: <?= $position['x'] ?>%; top: <?= $position['y'] ?>%;">
                        <?= htmlspecialchars($answer) ?>
                    </button>
                <?php endforeach; ?>
            </form>
        </div>
    </div>
</body>
</html>
