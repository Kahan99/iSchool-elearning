<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $userAnswers = $_POST['answer'];
    $correctAnswers = $_POST['correct_answer'];
    $score = 0;
    $total = count($userAnswers);

    foreach ($userAnswers as $index => $answer) {
        if ($answer == $correctAnswers[$index]) {
            $score++;
        }
    }

    $percentage = ($score / $total) * 100;
    echo "<h2>Quiz Results</h2>";
    echo "<p>Your score: $score out of $total ($percentage%)</p>";
    echo "<a href='Quiz.php'>Back to Quiz</a>";
}
?>