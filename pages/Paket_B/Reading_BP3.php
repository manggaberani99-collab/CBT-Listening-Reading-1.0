<?php
include "includes/Reading_BP3_logic.php";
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

    <title>Reading Part 3 - Paket <?php echo $paket; ?></title>
    <link rel="stylesheet" href="../../style/panel-soal-reading.css">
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
        <h2>📖 Reading Section Part 3</h2>

        <!-- ============================================ -->
        <!-- CARD 1: INSTRUKSI -->
        <!-- ============================================ -->
        <div class="card1">
            <h3 class="judul-instruksi">Instructions:</h3>

            <?php if ($instruksi): ?>
                <p class='isi-instruksi'><?php echo nl2br(htmlspecialchars($instruksi['instruction_content'])); ?></p>
            <?php else: ?>
                <p><em>Instruksi tidak ditemukan.</em></p>
            <?php endif; ?>
        </div>

        <!-- ============================================ -->
        <!-- FORM SOAL -->
        <!-- ============================================ -->

        <form action="Reading_BP3.php" method="POST" onsubmit="window.finishExam()">

            <?php
            $nomor_soal = 14; // Nomor soal global (14-31)
            $item_codes_list = []; // Collect item codes for JS

            // Loop untuk setiap Text Group namun disini hanya ada satu text group
            foreach ($questions as $group_name => $group_questions):
                $group_id = strtolower(str_replace(' ', '_', $group_name));

            ?>

                <!-- ============================================ -->
                <!-- WRAP UNTUK SETIAP KONTEN TEKS BACAAN -->
                <!-- ============================================ -->
                <div class="wrap-card">

                    <!-- CARD 3: KONTEN TEKS BACAAN -->

                    <div class="card3">
                        <?php
                        // Get the text file for this specific group
                        $text_file = $text_files[$group_name] ?? null;

                        if ($text_file && file_exists($text_file)) {
                            include $text_file;
                        } else {
                            echo "<p><em>Teks bacaan tidak ditemukan untuk: " . htmlspecialchars($group_name) . "</em></p>";
                        }
                        ?>
                    </div>
                    <!-- CARD 4: SOAL-SOAL untuk group ini -->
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
        <!-- ============================================ -->
        <!-- CARD 2: NAVIGASI SOAL -->
        <!-- ============================================ -->
        <div class="card2">
            <h3>Items Navigation</h3>
            <br>
            <div id="nav-buttons"></div>
        </div>
    </div>

    <?php include "../../layout/partials/footer.php"; ?>

    <!-- LOAD CONFIG FIRST, BEFORE secure_exam.js -->
    <script>
        // Set userId FIRST before any other scripts load
        window.userId = <?php echo $user_id; ?>;
        const itemCodes = <?php echo json_encode($item_codes_list); ?>;
    </script>

    <!-- Load Security Script FIRST -->
    <script src="../../js/secure_exam.js"></script>
    <!-- Then load Reading logic (which defines CONFIG with window.userId) -->
    <script src="../../js/Reading_BP3.js"></script>
    
    <script>
        // Set handlerUrl after Reading_BP3.js loads CONFIG
        CONFIG.handlerUrl = '../../service/audio_handler.php';
    </script>
</body>

</html>