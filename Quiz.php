<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once 'mainInclude/header.php';
include_once 'dbConnection.php'; // For database connection (if needed)
include_once 'config.php'; // For API key

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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

// AI Quiz Generation using Flask API
function generate_ai_quiz($topic, $num_questions) {
    $data = json_encode([
        'topic' => $topic,
        'num_questions' => $num_questions
    ]);

    $options = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => $data,
            'timeout' => 30 // Increased timeout since model loading might take time
        ]
    ];
    
    try {
        error_log("Attempting to connect to Flask server with data: " . $data);
        $context = stream_context_create($options);
        $response = @file_get_contents("http://localhost:5000/generate-quiz", false, $context);
        
        if ($response === false) {
            $error = error_get_last();
            error_log("Failed to connect to Flask server. Error: " . print_r($error, true));
            return [
                'success' => false,
                'error' => 'Failed to connect to AI service. Error: ' . ($error['message'] ?? 'Unknown error')
            ];
        }
        
        error_log("Received response from Flask server: " . $response);
        $quiz_data = json_decode($response, true);
        
        if (!isset($quiz_data['questions']) || !is_array($quiz_data['questions']) || count($quiz_data['questions']) === 0) {
            error_log("Invalid response format from Flask server: " . print_r($quiz_data, true));
            return [
                'success' => false,
                'error' => 'Invalid response from AI service'
            ];
        }
        
        return [
            'success' => true,
            'questions' => $quiz_data['questions']
        ];
    } catch (Exception $e) {
        error_log("Exception in generate_ai_quiz: " . $e->getMessage());
        return [
            'success' => false,
            'error' => 'Exception: ' . $e->getMessage()
        ];
    }
}

// Fallback function in case AI service fails
function generate_fallback_quiz($topic, $num_questions) {
    $sample_questions = [
        [
            'question' => "What is $topic?",
            'options' => ["A concept", "A place", "A person", "None of the above"],
            'correct_answer' => "A concept"
        ],
        [
            'question' => "Why is $topic important?",
            'options' => ["It helps learning", "It's fun", "It's hard", "No reason"],
            'correct_answer' => "It helps learning"
        ],
        [
            'question' => "Which of these relates to $topic?",
            'options' => ["Option 1", "Option 2", "Option 3", "Option 4"],
            'correct_answer' => "Option 1"
        ],
        [
            'question' => "How do you use $topic?",
            'options' => ["With practice", "With books", "With code", "All of these"],
            'correct_answer' => "All of these"
        ],
        [
            'question' => "Best resource for $topic?",
            'options' => ["Books", "Videos", "Practice", "All of these"],
            'correct_answer' => "All of these"
        ],
    ];
    
    $questions = [];
    for ($i = 0; $i < min($num_questions, count($sample_questions)); $i++) {
        $questions[] = $sample_questions[$i];
    }
    
    // If we need more questions than our samples, duplicate some
    while (count($questions) < $num_questions) {
        $idx = count($questions) % count($sample_questions);
        $questions[] = $sample_questions[$idx];
    }
    
    return $questions;
}

$step = 1;
$topic = '';
$num_questions = 5;
$questions = [];
$userAnswers = [];
$score = null;
$ai_error = null;
$loading = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST request received");
    error_log("POST data: " . print_r($_POST, true));
    
    if (isset($_POST['generate_quiz'])) {
        error_log("Generating quiz...");
        $topic = trim($_POST['topic']);
        $num_questions = (int)$_POST['num_questions'];
        
        error_log("Topic: " . $topic);
        error_log("Number of questions: " . $num_questions);
        
        if ($topic && $num_questions >= 1 && $num_questions <= 10) {
            // Try AI generation first
            error_log("Calling generate_ai_quiz...");
            $quiz_result = generate_ai_quiz($topic, $num_questions);
            error_log("Quiz result: " . print_r($quiz_result, true));
            
            if ($quiz_result['success']) {
                $questions = $quiz_result['questions'];
                $step = 2;
                error_log("Quiz generated successfully");
            } else {
                // If AI fails, use fallback with warning
                $ai_error = $quiz_result['error'];
                $questions = generate_fallback_quiz($topic, $num_questions);
                $step = 2;
                error_log("Using fallback quiz. AI Error: " . $ai_error);
            }
        } else {
            $error = "Please enter a valid topic and number of questions (1-10).";
            error_log("Validation error: " . $error);
        }
    } elseif (isset($_POST['submit_quiz'])) {
        $topic = $_POST['topic'];
        $num_questions = (int)$_POST['num_questions'];
        $questions = json_decode($_POST['questions_json'], true);
        $userAnswers = isset($_POST['answer']) ? $_POST['answer'] : [];
        $score = 0;
        
        foreach ($questions as $i => $q) {
            if (isset($userAnswers[$i]) && $userAnswers[$i] == $q['correct_answer']) {
                $score++;
            }
        }
        $step = 3;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AI Quiz Generator</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .quiz-container { max-width: 800px; margin: 40px auto; background: var(--light-bg); border-radius: 12px; box-shadow: var(--shadow); padding: 2rem; }
        .quiz-title { color: var(--primary-color); font-weight: 700; margin-bottom: 1.5rem; text-align: center; }
        .quiz-form label { font-weight: 500; color: var(--primary-color); margin-top: 1rem; display: block; }
        .quiz-form input[type="text"], .quiz-form input[type="number"] { width: 100%; margin-bottom: 1rem; padding: 0.8rem; border-radius: 4px; border: 1px solid #ddd; }
        .quiz-form button { margin-top: 1.5rem; padding: 0.7rem 1.5rem; font-weight: 500; }
        .question-block { margin-bottom: 2rem; background: #f9f9f9; padding: 1.2rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .question-block p { font-weight: 600; color: var(--primary-color); margin-bottom: 1rem; }
        .result { text-align: center; font-size: 1.3rem; color: var(--accent-color); margin-top: 2rem; }
        .option-label { display: block; margin: 10px 0; padding: 12px; border: 1px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.2s ease; }
        .option-label:hover { background-color: #f0f8ff; border-color: #bbd6fb; }
        input[type="radio"] { margin-right: 10px; }
        .error-banner { background-color: #ffecec; border-left: 4px solid #f44336; padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .loading { display: none; text-align: center; padding: 20px; }
        .loading img { width: 50px; height: 50px; }
        .score-highlight { font-size: 2rem; color: var(--primary-color); background: #f0f8ff; padding: 1rem; border-radius: 50%; width: 80px; height: 80px; line-height: 80px; text-align: center; margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .review-title { color: var(--primary-color); text-align: center; margin-top: 2rem; font-weight: 600; }
        .correct-answer { background-color: #d4edda; color: #155724; }
        .wrong-answer { background-color: #f8d7da; color: #721c24; }
        .answer-indicator { float: right; font-weight: bold; }
        .topic-suggestions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .topic-suggestion { background: #f0f8ff; border: 1px solid #bbd6fb; border-radius: 20px; padding: 5px 12px; font-size: 0.9rem; cursor: pointer; transition: all 0.2s ease; }
        .topic-suggestion:hover { background: #e0f0ff; }
    </style>
</head>
<body>
    <div class="quiz-container">
        <h2 class="quiz-title">AI Quiz Generator</h2>
        
        <?php if ($step === 1): ?>
            <!-- IMPORTANT FIX: Added action attribute to prevent default form submission behavior -->
            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" class="quiz-form" id="generate-form">
                <label for="topic">Quiz Topic:</label>
                <input type="text" id="topic" name="topic" required value="<?php echo htmlspecialchars($topic); ?>" placeholder="Enter a specific topic (e.g., Photosynthesis, World War II, Machine Learning)">
                
                <div class="topic-suggestions">
                    <span class="topic-suggestion" onclick="selectTopic('Photosynthesis')">Photosynthesis</span>
                    <span class="topic-suggestion" onclick="selectTopic('Machine Learning')">Machine Learning</span>
                    <span class="topic-suggestion" onclick="selectTopic('World War II')">World War II</span>
                    <span class="topic-suggestion" onclick="selectTopic('Solar System')">Solar System</span>
                    <span class="topic-suggestion" onclick="selectTopic('Human Anatomy')">Human Anatomy</span>
                </div>
                
                <label for="num_questions">Number of Questions (1-10):</label>
                <input type="number" id="num_questions" name="num_questions" min="1" max="10" value="<?php echo htmlspecialchars($num_questions); ?>" required>
                
                <button type="submit" name="generate_quiz" class="btn btn-primary" id="generate-btn">Generate Quiz</button>
                
                <?php if (isset($error)): ?>
                    <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
            </form>
            
            <div class="loading" id="loading">
                <p>Generating your quiz with AI... This might take a moment if it's the first time running the model.</p>
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
            
        <?php elseif ($step === 2): ?>
            <?php if ($ai_error): ?>
                <div class="error-banner">
                    <p><strong>Note:</strong> There was an issue connecting to the AI service (<?php echo htmlspecialchars($ai_error); ?>). Using standard questions instead.</p>
                </div>
            <?php endif; ?>
            
            <h3>Quiz on: <?php echo htmlspecialchars($topic); ?></h3>
            
            <!-- IMPORTANT FIX: Added action attribute to prevent default form submission behavior -->
            <form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" class="quiz-form">
                <input type="hidden" name="topic" value="<?php echo htmlspecialchars($topic); ?>">
                <input type="hidden" name="num_questions" value="<?php echo htmlspecialchars($num_questions); ?>">
                <input type="hidden" name="questions_json" value='<?php echo htmlspecialchars(json_encode($questions)); ?>'>
                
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
                
                <button type="submit" name="submit_quiz" class="btn btn-primary">Submit Quiz</button>
            </form>
            
        <?php elseif ($step === 3): ?>
            <div class="result">
                <h3>Quiz Results</h3>
                <p>Topic: <strong><?php echo htmlspecialchars($topic); ?></strong></p>
                
                <div class="score-highlight">
                    <?php echo $score; ?>/<?php echo $num_questions; ?>
                </div>
                
                <p>Score: <strong><?php echo round(($score/$num_questions)*100, 2); ?>%</strong></p>
                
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
                
                <div style="margin-top: 2rem;">
                    <!-- IMPORTANT FIX: Changed link to point to the correct file -->
                    <a href="Quiz.php" class="btn btn-outline-primary">Try Another Quiz</a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded');
        // Show loading screen when form is submitted
        const generateForm = document.getElementById('generate-form');
        const loadingDiv = document.getElementById('loading');
        const generateBtn = document.getElementById('generate-btn');
        
        if (generateForm && loadingDiv && generateBtn) {
            console.log('Form elements found');
            generateForm.addEventListener('submit', function(event) {
                console.log('Form submitted');
                // Validate form
                const topic = document.getElementById('topic').value.trim();
                const numQuestions = document.getElementById('num_questions').value;
                
                console.log('Topic:', topic);
                console.log('Number of questions:', numQuestions);
                
                if (topic && numQuestions >= 1 && numQuestions <= 10) {
                    console.log('Form validation passed');
                    // Hide form and show loading
                    generateForm.style.display = 'none';
                    loadingDiv.style.display = 'block';
                    generateBtn.disabled = true;
                } else {
                    console.log('Form validation failed');
                    // Prevent form submission if validation fails
                    event.preventDefault();
                }
            });
        } else {
            console.error('Some form elements not found:', {
                form: !!generateForm,
                loading: !!loadingDiv,
                button: !!generateBtn
            });
        }
    });
    
    // Function to fill in topic suggestion when clicked
    function selectTopic(topic) {
        console.log('Selected topic:', topic);
        document.getElementById('topic').value = topic;
    }
    </script>
</body>
</html>