<?php
include "includes/Listening_AP1_logic.php";
?>

<!DOCTYPE html>
<html lang="en" translate="no">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google" content="notranslate">

    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <title>Listening Part 1 - Paket <?php echo $paket; ?></title>
    <link rel="stylesheet" href="../../style/panel-soal-listening.css">
</head>

<div id="toast" style="
    position: fixed;
    top: 150px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(40,167,69,0.95);
    color: white;
    padding: 14px 28px;
    border-radius: 30px;
    font-size: 16px;
    font-weight: bold;
    z-index: 999999;
    display: none;
    box-shadow: 0 10px 30px rgba(0,0,0,.3);
">
    ✔ Instruksi selesai. Anda dapat memutar audio soal.
</div>

<body class="notranslate">

    <?php include "../../layout/partials/header-tes.php"; ?>

    <div class="container">
        <h2>🎧 Listening Section Part 1</h2>

        <!-- ============================================ -->
        <!-- CARD 1: INSTRUKSI -->
        <!-- ============================================ -->
        <div class="card1">
            <h3 class="judul-instruksi">Instructions:</h3>

            <div class="audio-instruksi-wrap">
                <img src="../../Aset/component/audio-guide-svgrepo-com.svg" alt="speaker">

                <audio id="audio-instruksi" src="../../Aset/Audio/INSTRUKSI PART 1.mp3" preload="metadata"></audio>

                <div class="player">
                    <button id="playinstruksi" <?php echo ($instruction_played > 0) ? 'disabled style="background-color: #28a745; color: white;"' : ''; ?>>
                        <?php echo ($instruction_played > 0) ? '✓ Instruction Played' : 'Play Instruction (1x only)'; ?>
                    </button>
                    <div class="time" id="time-instruksi">00:00 / 00:00</div>
                </div>
            </div>

            <?php if ($instruksi): ?>
                <p class='isi-instruksi'><?php echo nl2br(htmlspecialchars($instruksi['instruction_content'])); ?></p>
            <?php else: ?>
                <p><em>Instruksi tidak ditemukan.</em></p>
            <?php endif; ?>
        </div>

        <!-- ============================================ -->
        <!-- CARD 2: NAVIGASI SOAL -->
        <!-- ============================================ -->
        <div class="card2">
            <h3>Items Navigation</h3>
            <br>
            <div id="nav-buttons"></div>
        </div>

        <!-- ============================================ -->
        <!-- FORM SOAL -->
        <!-- ============================================ -->

        <form action="Listening_AP1.php" method="POST" onsubmit="return window.finishExam()">

            <?php
            $nomor_soal = 1; // Nomor soal global (1-12)
            $item_codes_list = []; // Collect item codes for JS

            // Loop untuk setiap Message Group (A, B, C, D)
            foreach ($questions as $group_name => $group_questions):
                $group_id = strtolower(str_replace(' ', '_', $group_name)); // Contoh: message_a
                $current_play_count = $message_play_counts[$group_name];
            ?>

                <!-- ============================================ -->
                <!-- WRAP UNTUK SETIAP MESSAGE -->
                <!-- ============================================ -->
                <div class="wrap-card">

                    <!-- CARD 3: AUDIO PLAYER untuk Message ini -->
                    <div class="card3">
                        <h3 class="judul-audio">Audio - <?php echo htmlspecialchars($group_name); ?></h3>

                        <div class="audiowrap">
                            <img src="../../Aset/component/audio-svgrepo-com.svg" alt="speaker">

                            <audio id="audio-<?php echo $group_id; ?>"
                                src="<?php echo $audio_files[$group_name]; ?>"
                                preload="metadata">
                            </audio>

                            <div class="player">
                                <button type="button"
                                    class="play-btn"
                                    data-group="<?php echo $group_id; ?>"
                                    data-message="<?php echo $group_name; ?>"
                                    data-play="1"
                                    <?php echo ($instruction_played == 0 || $current_play_count >= 1) ? 'disabled' : ''; ?>>
                                    Play 1
                                </button>
                                <button type="button"
                                    class="play-btn"
                                    data-group="<?php echo $group_id; ?>"
                                    data-message="<?php echo $group_name; ?>"
                                    data-play="2"
                                    <?php echo ($current_play_count < 1 || $current_play_count >= 2) ? 'disabled' : ''; ?>>
                                    Play 2
                                </button>
                                <div class="time" id="time-<?php echo $group_id; ?>">00:00 / 00:00</div>
                            </div>
                        </div>

                        <div id="info-<?php echo $group_id; ?>" class="audio-limit-info">
                            <?php
                            if ($instruction_played == 0) {
                                echo '⏳ Harap dengarkan instruksi terlebih dahulu';
                            } else {
                                $sisa = 2 - $current_play_count;
                                if ($sisa > 0) {
                                    echo "🎧 Sisa pemutaran: <strong>{$sisa}/2</strong>";
                                } else {
                                    echo '🎧 Batas pemutaran habis ⛔️';
                                }
                            }
                            ?>
                        </div>

                        <div id="warning-<?php echo $group_id; ?>" class="audio-limit-warning" style="<?php echo ($current_play_count >= 2) ? '' : 'display: none;'; ?>">
                            ⛔ Batas pemutaran audio telah tercapai (2/2)
                        </div>

                    </div>
                    <!-- CARD 4: SOAL-SOAL untuk Message ini -->
                    <div class="card4">
                        <h3 class="judul-panel-soal">Questions: <?php echo htmlspecialchars($group_name); ?></h3>

                        <?php foreach ($group_questions as $question):
                            $item_codes_list[] = $question['item_code'];
                        ?>

                            <div class="question-item">
                                <p class="pertanyaan" id="item<?php echo $question['item_code']; ?>">
                                    <?php echo htmlspecialchars($nomor_soal . ". " . $question['question_text']); ?>
                                </p>

                                <label class="radio-option">
                                    <input type="radio"
                                        name="<?php echo $question['item_code']; ?>"
                                        value="A"
                                        required>
                                    A. <?php echo htmlspecialchars($question['option_a']); ?>
                                </label>

                                <label class="radio-option">
                                    <input type="radio"
                                        name="<?php echo $question['item_code']; ?>"
                                        value="B">
                                    B. <?php echo htmlspecialchars($question['option_b']); ?>
                                </label>

                                <label class="radio-option">
                                    <input type="radio"
                                        name="<?php echo $question['item_code']; ?>"
                                        value="C">
                                    C. <?php echo htmlspecialchars($question['option_c']); ?>
                                </label>

                                <label class="radio-option">
                                    <input type="radio"
                                        name="<?php echo $question['item_code']; ?>"
                                        value="D">
                                    D. <?php echo htmlspecialchars($question['option_d']); ?>
                                </label>
                            </div>

                            <?php $nomor_soal++; // Increment nomor soal 
                            ?>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endforeach; ?>

            <!-- ============================================ -->
            <!-- TOMBOL SUBMIT -->
            <!-- ============================================ -->
            <div class="tbl-tbl">
                <button type="submit">💾 Simpan Jawaban</button>
            </div>

        </form>

    </div>

    <?php include "../../layout/partials/footer.php"; ?>

    <!-- LOAD CONFIG FIRST, BEFORE secure_exam.js -->
    <script>
        // ============================================
        // KONFIGURASI DARI PHP Ke JS
        // ============================================
        const CONFIG = {
            user_id: <?php echo $user_id; ?>,
            paket: '<?php echo $paket; ?>',
            part: '<?php echo $part; ?>',
            maxPlays: 2,
            handlerUrl: '../../service/audio_handler.php'
        };

        window.userId = <?php echo $user_id; ?>;

        const itemCodes = <?php echo json_encode($item_codes_list); ?>;

        const instruksiAudio = {
            element: document.getElementById('audio-instruksi'),
            button: document.getElementById('playinstruksi'),
            timeDisplay: document.getElementById('time-instruksi'),
            sudahDiputar: <?php echo ($instruction_played > 0) ? 'true' : 'false'; ?>,
            selesai: <?php echo ($instruction_played > 0) ? 'true' : 'false'; ?>
        };

        const audioStates = {};
        <?php foreach ($questions as $group_name => $group_questions):
            $group_id = strtolower(str_replace(' ', '_', $group_name));
        ?>
            audioStates['<?php echo $group_id; ?>'] = {
                element: document.getElementById('audio-<?php echo $group_id; ?>'),
                timeDisplay: document.getElementById('time-<?php echo $group_id; ?>'),
                infoDisplay: document.getElementById('info-<?php echo $group_id; ?>'),
                warningDisplay: document.getElementById('warning-<?php echo $group_id; ?>'),
                playCount: <?php echo $message_play_counts[$group_name]; ?>,
                messageName: '<?php echo $group_name; ?>'
            };
        <?php endforeach; ?>
    </script>

    <!-- Load Security Script FIRST -->
    <script src="../../js/secure_exam.js"></script>
    <!-- Then load page-specific logic -->
    <script src="../../js/Listening_AP1.js"></script>

</body>

</html>