<?php
session_start();

// 1. INITIALIZE SESSION VARIABLES
if (!isset($_SESSION['score'])) $_SESSION['score'] = 0;
if (!isset($_SESSION['seen_ids'])) $_SESSION['seen_ids'] = array();
if (!isset($_SESSION['saved'])) $_SESSION['saved'] = false; // Flag to prevent duplicate saves

$conn = mysqli_connect("localhost", "root", "", "quiz_db");

// Handle Reset/Play Again
if (isset($_POST['play_again'])) {
    $_SESSION['score'] = 0;
    $_SESSION['seen_ids'] = array();
    $_SESSION['saved'] = false; 
    header("Location: quiz.php");
    exit();
}

// 2. Handle Answer Submission
if (isset($_POST['user_choice'])) {
    $user_answer = $_POST['user_choice'];
    $correct_answer = $_POST['correct_val'];
    $current_id = $_POST['current_id'];

    if (!in_array($current_id, $_SESSION['seen_ids'])) {
        $_SESSION['seen_ids'][] = $current_id;
        if (trim($user_answer) == trim($correct_answer)) {
            $_SESSION['score']++;
        }
    }
    header("Location: quiz.php");
    exit();
}

// 3. Get Next Question
$finished = false;
$row = null;

if (!empty($_SESSION['seen_ids'])) {
    $seen_list = implode(",", array_map('intval', $_SESSION['seen_ids']));
    $sql = "SELECT * FROM questions WHERE id NOT IN ($seen_list) ORDER BY RAND() LIMIT 1";
} else {
    $sql = "SELECT * FROM questions ORDER BY RAND() LIMIT 1";
}

$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

// 4. CHECK IF FINISHED AND SAVE SCORE
if (!$row) {
    $finished = true;
    
    // Save to DB only if we haven't saved this specific session result yet
    if ($_SESSION['saved'] === false && !empty($_SESSION['seen_ids'])) {
        $final_score = $_SESSION['score'];
        $total_q = count($_SESSION['seen_ids']);
        
        $save_sql = "INSERT INTO scores (score, total_questions) VALUES ($final_score, $total_q)";
        mysqli_query($conn, $save_sql);
        
        $_SESSION['saved'] = true; // Mark as saved
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Quiz Game</title>
    <link rel="stylesheet" href="bootstrap-5.3.8-examples/assets/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #f0faf7; }
        .navbar { background-color: #4db6ac !important; border-bottom: 4px solid #3d8e87; }
        .image-box { background: #4db6ac; padding: 15px; border-radius: 12px; height: 350px; display: flex; align-items: center; justify-content: center; margin-bottom: 25px; border: 8px solid white; }
        .image-box img { max-height: 100%; max-width: 100%; border-radius: 5px; }
        .ans-btn { background: #4db6ac; color: white; border: none; padding: 20px; width: 100%; font-weight: bold; font-size: 1.2rem; border-radius: 8px; transition: 0.2s; }
        .is-correct { background-color: #28a745 !important; color: white !important; } 
        .is-wrong { background-color: #dc3545 !important; color: white !important; }
        .disabled-btn { opacity: 0.8; cursor: not-allowed; }
        
        /* Modal Teal Styling */
        .text-teal { color: #4db6ac; }
    </style>
</head>
<body>

    <nav class="navbar navbar-dark mb-4 shadow-sm">
        <div class="container-fluid justify-content-center">
            <span class="navbar-text text-white fs-4 fw-bold">Score: <?php echo $_SESSION['score']; ?></span>
        </div>
    </nav>

    <div class="container text-center" style="max-width: 800px;">
        <?php if ($row): ?>
            <div class="image-box shadow">
                <img src="<?php echo $row['img']; ?>" alt="Question">
            </div>

            <form id="quizForm" method="POST">
                <input type="hidden" name="correct_val" id="correct_val" value="<?php echo htmlspecialchars($row['correct']); ?>">
                <input type="hidden" name="current_id" value="<?php echo $row['id']; ?>">
                <input type="hidden" name="user_choice" id="user_choice_input">
                
                <div class="row g-3">
                    <div class="col-6"><button type="button" onclick="handlePick(this)" class="btn ans-btn shadow-sm"><?php echo $row['a1']; ?></button></div>
                    <div class="col-6"><button type="button" onclick="handlePick(this)" class="btn ans-btn shadow-sm"><?php echo $row['a2']; ?></button></div>
                    <div class="col-6"><button type="button" onclick="handlePick(this)" class="btn ans-btn shadow-sm"><?php echo $row['a3']; ?></button></div>
                    <div class="col-6"><button type="button" onclick="handlePick(this)" class="btn ans-btn shadow-sm"><?php echo $row['a4']; ?></button></div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="finishModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header border-0">
        </div>
      <div class="modal-body text-center pb-3">
        <h1 class="display-1">🏆</h1>
        <h2 class="fw-bold">Quiz Complete!</h2>
        <p class="text-muted">Your final score is</p>
        <h1 class="display-2 fw-bold text-teal"><?php echo $_SESSION['score']; ?></h1>
        <p class="fs-5">Way to go!</p>
      </div>
      <div class="modal-footer border-0 justify-content-center pb-5">
        <form method="POST">
            <button type="submit" name="play_again" class="btn btn-lg px-5 shadow-sm" style="background-color: #4db6ac; color: white; font-weight: bold; border-radius: 30px;">
                Play Again
            </button>
        </form>
      </div>
    </div>
  </div>
</div>

    <script src="bootstrap-5.3.8-examples/assets/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    // Trigger Modal when PHP says finished
    <?php if ($finished): ?>
        var myModal = new bootstrap.Modal(document.getElementById('finishModal'));
        myModal.show();
    <?php endif; ?>

    function handlePick(selectedBtn) {
        var correctAnswerText = document.getElementById('correct_val').value.trim();
        var selectedText = selectedBtn.innerText.trim();
        var allButtons = document.querySelectorAll('.ans-btn');
        
        allButtons.forEach(function(btn) {
            btn.onclick = null;
            btn.classList.add('disabled-btn'); 
            if (btn.innerText.trim() === correctAnswerText) {
                btn.classList.add('is-correct');
            }
        });

        if (selectedText !== correctAnswerText) {
            selectedBtn.classList.add('is-wrong');
        }

        document.getElementById('user_choice_input').value = selectedText;

        setTimeout(function() {
            document.getElementById('quizForm').submit();
        }, 1500);
    }
    </script>
</body>
</html>