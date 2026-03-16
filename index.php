<?php
session_start();

// Fetch one word from the Random Word API. Returns null on failure.
function fetchWord(int $length, int $diff): ?string {
    $url = "https://random-word-api.herokuapp.com/word?length={$length}&diff={$diff}";

    // Prefer cURL; fall back to file_get_contents
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
    } else {
        $response = @file_get_contents($url);
    }

    if (!$response) return null;
    $words = json_decode($response, true);
    return isset($words[0]) ? strtolower(trim($words[0])) : null;
}

// Action handling
$action = $_POST['action'] ?? '';
$error  = '';

if ($action === 'new_game') {
    $length = max(4, min(10, intval($_POST['length'] ?? 6)));
    $diff   = max(1, min(5,  intval($_POST['diff']   ?? 2)));

    $word = fetchWord($length, $diff);
    if ($word) {
        $_SESSION['word']      = $word;
        $_SESSION['guessed']   = [];
        $_SESSION['wrong']     = 0;
        $_SESSION['max_wrong'] = 6;
        $_SESSION['status']    = 'playing';
        $_SESSION['length']    = $length;
        $_SESSION['diff']      = $diff;
    } else {
        $error = "Couldn't fetch a word right now. The API may be busy — please try again.";
        $_SESSION['status'] = 'idle';
    }
}

if ($action === 'guess' && ($_SESSION['status'] ?? '') === 'playing') {
    $letter = strtolower(trim($_POST['letter'] ?? ''));
    if (strlen($letter) === 1 && ctype_alpha($letter)) {
        if (!in_array($letter, $_SESSION['guessed'] ?? [])) {
            $_SESSION['guessed'][] = $letter;

            if (strpos($_SESSION['word'], $letter) === false) {
                $_SESSION['wrong']++;
            }

            // Win: every letter in the word has been guessed
            $allRevealed = true;
            foreach (str_split($_SESSION['word']) as $char) {
                if (!in_array($char, $_SESSION['guessed'])) {
                    $allRevealed = false;
                    break;
                }
            }
            if ($allRevealed)                              $_SESSION['status'] = 'won';
            if ($_SESSION['wrong'] >= $_SESSION['max_wrong']) $_SESSION['status'] = 'lost';
        }
    }
}

if ($action === 'reset') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Read session into view variables
$word      = $_SESSION['word']      ?? null;
$guessed   = $_SESSION['guessed']   ?? [];
$wrong     = $_SESSION['wrong']     ?? 0;
$maxWrong  = $_SESSION['max_wrong'] ?? 6;
$status    = $_SESSION['status']    ?? 'idle';
$selLength = $_SESSION['length']    ?? 6;
$selDiff   = $_SESSION['diff']      ?? 2;

$diffLabels = [1 => 'Easy', 2 => 'Medium-Easy', 3 => 'Medium', 4 => 'Medium-Hard', 5 => 'Hard'];
$alphabet   = range('a', 'z');

$wordDisplay = [];
if ($word) {
    foreach (str_split($word) as $char) {
        $wordDisplay[] = ['letter' => $char, 'revealed' => in_array($char, $guessed)];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hangman</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="chalk-dust"></div>

<header>
    <h1 class="title">H<span class="title-accent">A</span>NGM<span class="title-accent">A</span>N</h1>
    <?php if ($status !== 'idle'): ?>
    <form method="post" style="display:inline">
        <input type="hidden" name="action" value="reset">
        <button class="btn-ghost" type="submit">↩ New Game</button>
    </form>
    <?php endif; ?>
</header>

<main>

<?php if ($status === 'idle'): ?>
<section class="start-screen">
    <p class="subtitle">Guess the word before the man swings.</p>

    <?php if ($error): ?>
        <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" class="start-form">
        <input type="hidden" name="action" value="new_game">

        <div class="form-group">
            <label for="diff">Difficulty</label>
            <div class="diff-buttons">
                <?php foreach ($diffLabels as $val => $label): ?>
                <label class="diff-opt">
                    <input type="radio" name="diff" value="<?= $val ?>"
                        <?= $val == $selDiff ? 'checked' : '' ?>>
                    <span><?= $label ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="length">Word Length: <span id="length-display"><?= $selLength ?></span> letters</label>
            <input type="range" id="length" name="length"
                   min="4" max="10" value="<?= $selLength ?>"
                   oninput="document.getElementById('length-display').textContent=this.value">
            <div class="range-labels"><span>4</span><span>10</span></div>
        </div>

        <button class="btn-primary" type="submit">Start Game</button>
    </form>
</section>

<?php else: ?>
<section class="game-screen">

    <div class="game-layout">

        <div class="gallows-wrap">
            <?php include_once 'hangman_svg.php'; ?>
            <div class="wrong-count">
                <span class="wrong-num"><?= $wrong ?></span>
                <span class="wrong-sep">/</span>
                <span class="wrong-max"><?= $maxWrong ?></span>
                <span class="wrong-label"> wrong</span>
            </div>
        </div>

        <div class="right-panel">

            <?php if ($status === 'won'): ?>
            <div class="status-banner won">
                You got it! The word was <strong><?= htmlspecialchars($word) ?></strong>
            </div>
            <?php elseif ($status === 'lost'): ?>
            <div class="status-banner lost">
                Game over. The word was <strong><?= htmlspecialchars($word) ?></strong>
            </div>
            <?php endif; ?>

            <div class="word-display" aria-label="Word">
                <?php foreach ($wordDisplay as $cell): ?>
                <?php
                    if ($cell['revealed'])                        $cls = 'letter-cell revealed';
                    elseif ($status === 'lost')                   $cls = 'letter-cell missed';
                    else                                          $cls = 'letter-cell';
                    $showLetter = $cell['revealed'] || $status === 'lost';
                ?>
                <div class="<?= $cls ?>">
                    <span class="letter-char"><?= $showLetter ? htmlspecialchars(strtoupper($cell['letter'])) : '' ?></span>
                    <span class="letter-line"></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="game-meta">
                <span class="badge"><?= htmlspecialchars($diffLabels[$selDiff] ?? '') ?></span>
                <span class="badge"><?= strlen($word) ?> letters</span>
            </div>

            <?php if ($status === 'playing'): ?>
            <div class="keyboard" id="keyboard">
                <?php foreach ($alphabet as $letter): ?>
                    <?php
                        $isGuessed = in_array($letter, $guessed);
                        $isCorrect = $isGuessed && strpos($word, $letter) !== false;
                        $isWrong   = $isGuessed && strpos($word, $letter) === false;
                        $cls = $isCorrect ? 'key correct' : ($isWrong ? 'key wrong' : 'key');
                    ?>
                    <form method="post" style="display:inline" class="key-form">
                        <input type="hidden" name="action" value="guess">
                        <input type="hidden" name="letter" value="<?= $letter ?>">
                        <button type="submit" class="<?= $cls ?>"
                                <?= $isGuessed ? 'disabled' : '' ?>
                                data-letter="<?= $letter ?>">
                            <?= strtoupper($letter) ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <form method="post" class="play-again-form">
                <input type="hidden" name="action" value="new_game">
                <input type="hidden" name="length" value="<?= $selLength ?>">
                <input type="hidden" name="diff"   value="<?= $selDiff ?>">
                <button class="btn-primary" type="submit">Play Again</button>
            </form>
            <?php endif; ?>

        </div>
    </div>

</section>
<?php endif; ?>

</main>

<script src="game.js"></script>
</body>
</html>