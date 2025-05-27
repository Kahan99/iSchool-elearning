<?php
// Ultra-simple quiz generator with enhanced styling

// Start a session only if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Force errors to display
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include header and database connection
include_once 'mainInclude/header.php';
include_once 'dbConnection.php';

// Add quiz CSS
echo '<link rel="stylesheet" href="css/quiz-style.css">';

// Check if user has access to quizzes
$allow_access = false;

if (isset($_SESSION['is_login']) && isset($_SESSION['stuLogEmail'])) {
    $stuLogEmail = $_SESSION['stuLogEmail'];
    $stmt = $conn->prepare("SELECT * FROM courseorder WHERE stu_email = ?");
    $stmt->bind_param("s", $stuLogEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    $allow_access = $result->num_rows > 0;
    $stmt->close();
}

if (!$allow_access) {
    echo '<div class="container mt-5 pt-5"><div class="alert alert-warning text-center" role="alert">You need to be enrolled in at least one course to access the quiz section.<br><a href="courses.php" class="alert-link">Browse Courses</a></div></div>';
    include_once 'mainInclude/footer.php';
    exit();
}

// Initialize variables
$step = isset($_SESSION['quiz_step']) ? $_SESSION['quiz_step'] : 1;
$topic = isset($_SESSION['quiz_topic']) ? $_SESSION['quiz_topic'] : '';
$num_questions = isset($_SESSION['quiz_num_questions']) ? $_SESSION['quiz_num_questions'] : 5;
$questions = isset($_SESSION['quiz_questions']) ? $_SESSION['quiz_questions'] : [];
$userAnswers = isset($_SESSION['quiz_answers']) ? $_SESSION['quiz_answers'] : [];
$score = isset($_SESSION['quiz_score']) ? $_SESSION['quiz_score'] : null;
$error = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form was submitted
    if (isset($_POST['generate_quiz'])) {
        // Store form data in session
        $_SESSION['quiz_topic'] = $topic = trim($_POST['topic']);
        $_SESSION['quiz_num_questions'] = $num_questions = (int)$_POST['num_questions'];
        
        if ($topic && $num_questions >= 1 && $num_questions <= 10) {
            // Prepare data for Flask API
            $data = json_encode([
                'topic' => $topic,
                'num_questions' => $num_questions
            ]);
            
            // Set up options
            $options = [
                'http' => [
                    'method'  => 'POST',
                    'header'  => "Content-Type: application/json\r\n",
                    'content' => $data,
                    'timeout' => 60
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ]
            ];
            
            // Make API request
            $context = stream_context_create($options);
            $response = @file_get_contents("http://localhost:5000/generate-quiz", false, $context);
            
            // Try alternate IP if localhost fails
            if ($response === false) {
                $response = @file_get_contents("http://127.0.0.1:5000/generate-quiz", false, $context);
            }
            
            if ($response === false) {
                $error = "Could not connect to quiz generator API. Please make sure the Flask server is running.";
            } else {
                $quiz_data = json_decode($response, true);
                
                if (isset($quiz_data['questions']) && is_array($quiz_data['questions']) && count($quiz_data['questions']) > 0) {
                    // Store questions in session
                    $_SESSION['quiz_questions'] = $questions = $quiz_data['questions'];
                    $_SESSION['quiz_step'] = $step = 2;
                } else {
                    $error = "Invalid response from quiz generator.";
                }
            }
        } else {
            $error = "Please enter a valid topic and number of questions (1-10).";
        }
    } elseif (isset($_POST['submit_quiz'])) {
        // Step 2: User submitted quiz answers
        $userAnswers = isset($_POST['answer']) ? $_POST['answer'] : [];
        $score = 0;
        
        // Calculate score
        foreach ($questions as $i => $q) {
            if (isset($userAnswers[$i]) && $userAnswers[$i] === $q['correct_answer']) {
                $score++;
            }
        }
        
        // Store results in session and move to step 3
        $_SESSION['quiz_answers'] = $userAnswers;
        $_SESSION['quiz_score'] = $score;
        $_SESSION['quiz_step'] = $step = 3;
    } elseif (isset($_POST['try_again'])) {
        // Reset to step 1 but keep topic in field
        $_SESSION['quiz_step'] = $step = 1;
        $_SESSION['quiz_questions'] = $questions = [];
        $_SESSION['quiz_answers'] = $userAnswers = [];
        $_SESSION['quiz_score'] = $score = null;
    } elseif (isset($_POST['start_over'])) {
        // Complete reset
        // Keep session for user login but reset quiz-related sessions
        $_SESSION['quiz_step'] = 1;
        $_SESSION['quiz_topic'] = '';
        $_SESSION['quiz_num_questions'] = 5;
        $_SESSION['quiz_questions'] = [];
        $_SESSION['quiz_answers'] = [];
        $_SESSION['quiz_score'] = null;
        
        $step = 1;
        $topic = '';
        $num_questions = 5;
        $questions = [];
        $userAnswers = [];
        $score = null;
    }
}

// Update session
$_SESSION['quiz_step'] = $step;
?>

<div class="container mt-4">
    <div class="quiz-container">
        <h2 class="quiz-title">AI Quiz Generator</h2>
        
        <?php if ($error): ?>
            <div class="error-banner">
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($step === 1): ?>
            <!-- Step 1: Generate Quiz Form -->
            <form method="POST" action="" class="quiz-form">
                <label for="topic">Quiz Topic:</label>
                <input type="text" id="topic" name="topic" value="<?php echo htmlspecialchars($topic); ?>" required placeholder="Enter a topic (e.g., Photosynthesis, Machine Learning)">
                
                <div class="topic-suggestions">
                    <button type="button" class="topic-btn" onclick="document.getElementById('topic').value='Photosynthesis'">Photosynthesis</button>
                    <button type="button" class="topic-btn" onclick="document.getElementById('topic').value='Machine Learning'">Machine Learning</button>
                    <button type="button" class="topic-btn" onclick="document.getElementById('topic').value='World War II'">World War II</button>
                    <button type="button" class="topic-btn" onclick="document.getElementById('topic').value='Solar System'">Solar System</button>
                    <button type="button" class="topic-btn" onclick="document.getElementById('topic').value='Human Anatomy'">Human Anatomy</button>
                    <button type="button" class="topic-btn" onclick="document.getElementById('topic').value='Python Programming'">Python Programming</button>
                </div>
                
                <label for="num_questions">Number of Questions (1-10):</label>
                <input type="number" id="num_questions" name="num_questions" value="<?php echo htmlspecialchars($num_questions); ?>" min="1" max="10" required>
                
                <button type="submit" name="generate_quiz" value="1" class="btn btn-primary">Generate Quiz</button>
            </form>
        <?php elseif ($step === 2): ?>
            <!-- Step 2: Display Quiz -->
            <h3>Quiz on: <?php echo htmlspecialchars($topic); ?></h3>
            
            <form method="POST" action="" class="quiz-form">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="question-block">
                        <p><?php echo ($i+1) . ". " . htmlspecialchars($q['question']); ?></p>
                        
                        <?php foreach ($q['options'] as $option): ?>
                            <label class="option-label">
                                <input type="radio" name="answer[<?php echo $i; ?>]" value="<?php echo htmlspecialchars($option); ?>" required>
                                <?php echo htmlspecialchars($option); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                
                <div class="d-flex justify-content-between">
                   
                    <button type="submit" name="submit_quiz" value="1" class="btn btn-primary">Submit Answers</button>
                </div>
            </form>
        <?php elseif ($step === 3): ?>
            <!-- Step 3: Results Display -->
            <div class="result">
                <h3>Quiz Results</h3>
                <p>Topic: <strong><?php echo htmlspecialchars($topic); ?></strong></p>
                
                <div class="score-highlight">
                    <?php echo $score; ?>/<?php echo count($questions); ?>
                </div>
                
                <p>Score: <strong><?php echo round(($score/count($questions))*100, 2); ?>%</strong></p>
                
                <h4 class="review-title">Review Your Answers</h4>
                
                <?php foreach ($questions as $i => $q): ?>
                    <div class="question-block">
                        <p><?php echo ($i+1) . ". " . htmlspecialchars($q['question']); ?></p>
                        
                        <ul style="list-style-type: none; padding-left: 0;">
                            <?php foreach ($q['options'] as $option): ?>
                                <li class="option-label <?php 
                                    if ($option === $q['correct_answer']) echo 'correct-answer';
                                    elseif (isset($userAnswers[$i]) && $userAnswers[$i] === $option && $option !== $q['correct_answer']) echo 'wrong-answer';
                                ?>">
                                    <?php echo htmlspecialchars($option); ?>
                                    
                                    <?php if ($option === $q['correct_answer']): ?>
                                        <span class="answer-indicator">✓</span>
                                    <?php elseif (isset($userAnswers[$i]) && $userAnswers[$i] === $option): ?>
                                        <span class="answer-indicator">✗</span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                
                <form method="POST" action="" class="mt-4">
                    <div class="d-flex justify-content-between">
                        <button type="submit" name="try_again" value="1" class="btn btn-outline-primary">Try Different Topic</button>
                        <button type="submit" name="start_over" value="1" class="btn btn-primary">Start Over</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php 
// Include footer
include_once 'mainInclude/footer.php';
?> 