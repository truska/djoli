<?php
// Include database connection
require __DIR__ . '/../../private/bootstrap.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Check the database connection
$connectionStatus = DB::testConnection();

// Base URL for assets
require_once __DIR__ . '/../includes/site-origin.php';
$baseURL = siteOrigin();

// Determine the quiz ID
if (isset($_GET['friendly_name'])) {
    $friendlyName = trim($_GET['friendly_name']);
    error_log("Friendly name: " . $friendlyName);

    if ($friendlyName === '') {
        die('Error: friendly_name parameter is empty.');
    }
    $stmt = DB::query('SELECT id FROM quiz WHERE friendly_name = ?', [$friendlyName]);
    $quizId = $stmt->fetchColumn();
    if ($quizId === false) {
        die('Quiz not found for friendly name: ' . htmlspecialchars($friendlyName));
    }
    $quizId = (int) $quizId;
} elseif (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $quizId = (int)$_GET['id'];
} else {
    die("Invalid quiz request.");
}

// Reset session variables if the quiz ID changes or the session is uninitialized
if (!isset($_SESSION['current_question']) || !isset($_SESSION['quiz_id']) || $_SESSION['quiz_id'] != $quizId) {
    $_SESSION['current_question'] = 0;
    $_SESSION['quiz_id'] = $quizId;
}


// Fetch quiz details, questions, answers, etc. (Existing logic continues...)
// Fetch quiz details
$query = "SELECT name, correctsound, wrongsound, correctgif, wronggif FROM quiz WHERE id = $quizId";
$result = DB::query($query);
$quiz = ($result)->fetch(PDO::FETCH_ASSOC);
if (!$quiz) {
    die("Quiz not found.");
}

// Fetch quiz background images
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
$background = $backgrounds[array_rand($backgrounds)];

// Fetch questions and answers for the quiz
$query = "
    SELECT qq.id AS question_id, 
           qq.name AS question, 
           qa.id AS answer_id, 
           qa.name AS answer, 
           qa.correct AS correct_answer_id
    FROM quiz_questions qq
    LEFT JOIN quiz_answers qa ON qa.questionid = qq.id
    WHERE qq.quizid = $quizId
    ORDER BY qq.id, qa.id";

$result = DB::query($query);
$quizData = [];
while ($row = ($result)->fetch(PDO::FETCH_ASSOC)) {
    $quizData[] = $row;
}
if (empty($quizData)) {
    die("No questions found for this quiz.");
}

// Organize data into a structured format
$questions = [];
foreach ($quizData as $row) {
    if (!isset($questions[$row['question_id']])) {
        $questions[$row['question_id']] = [
            'question' => $row['question'],
            'correct' => null,
            'answers' => []
        ];
    }
    $questions[$row['question_id']]['answers'][$row['answer_id']] = $row['answer'];
    if ($row['correct_answer_id'] == 1) {
        $questions[$row['question_id']]['correct'] = $row['answer_id'];
    }
}
$questions = array_values($questions);

// Check if the quiz is complete
if ($_SESSION['current_question'] >= count($questions)) {
    header("Location: completion.php");
    exit;
}

$currentQuestion = $questions[$_SESSION['current_question']];
$correct = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = $_POST['answer'] ?? -1;
    if ($selected == $currentQuestion['correct']) {
        $correct = true;
        $_SESSION['current_question']++;
    } else {
        $correct = false;
    }
}

// Generate random positions for answers
$usedPositions = [];
function getRandomPosition($usedPositions, $containerWidth = 90, $containerHeight = 40, $minDistance = 15) {
    do {
        $x = rand(0, $containerWidth - 10);
        $y = rand(0, $containerHeight - 10);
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

$buttonPositions = [];
foreach (array_keys($currentQuestion['answers']) as $answerId) {
    $buttonPositions[$answerId] = getRandomPosition($usedPositions);
    $usedPositions[] = $buttonPositions[$answerId];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($quiz['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: url('<?= $background ?>') no-repeat center center fixed;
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
            height: 40vh;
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
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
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
        function handleResult(correct) {
            const overlay = document.getElementById('overlay-animation');
            const audio = document.getElementById(correct ? 'correctSound' : 'wrongSound');

            // Show overlay and play audio
            overlay.style.display = 'block';
            audio.play();

            // After 3 seconds, redirect for correct answers or hide overlay for wrong ones
            setTimeout(() => {
                if (correct) {
                    window.location.href = "index.php?id=<?= $quizId ?>";
                } else {
                    overlay.style.display = 'none';
                }
            }, 3000);
        }
    </script>
</head>
<body onload="<?= $correct !== null ? 'handleResult(' . ($correct ? 'true' : 'false') . ')' : '' ?>">

<div id="overlay-animation">
   <!-- <img src="<?= $correct ? $baseURL . '/filestore/images/quiz/animation-christmas-1.gif' : $baseURL . '/filestore/images/quiz/animation-christmas-2.gif' ?>" alt="Animation"> -->
   <img src="<?= $correct ? $baseURL . '/filestore/images/quiz/' . $quiz['correctgif'] : $baseURL . '/filestore/images/quiz/' . $quiz['wronggif'] ?>" alt="Animation">

</div>

<audio id="correctSound">
    <source src="<?= $baseURL . '/filestore/files/quiz/' . $quiz['correctsound'] ?>" type="audio/mpeg">
</audio>
<audio id="wrongSound">
    <source src="<?= $baseURL . '/filestore/files/quiz/' . $quiz['wrongsound'] ?>" type="audio/mpeg">
</audio>

<div class="container">
    <div class="question-card">
        <h1 class="mb-4">🎄 <?= htmlspecialchars($quiz['name']) ?> 🎅</h1>
        <?php if ($correct === true): ?>
            <h2 class="text-success">🎉 Correct! 🎉</h2>
        <?php elseif ($correct === false): ?>
            <h2 class="text-danger">❌ Whoops! Try Again! ❌</h2>
        <?php endif; ?>
        <h3><?= htmlspecialchars($currentQuestion['question']) ?></h3>
    </div>

    <div class="button-container">
        <form method="POST">
            <?php foreach ($currentQuestion['answers'] as $answerId => $answer): ?>
                <button type="submit" name="answer" value="<?= $answerId ?>" 
                        class="btn btn-danger btn-lg"
                        style="left: <?= $buttonPositions[$answerId]['x'] ?>%; top: <?= $buttonPositions[$answerId]['y'] ?>%;">
                    <?= htmlspecialchars($answer) ?>
                </button>
            <?php endforeach; ?>
        </form>
    </div>
</div>
</body>
</html>
