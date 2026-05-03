<?php
include "includes/Reading_AP5_logic.php";
?>

<!DOCTYPE html>
<html lang="en" translate="no">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google" content="notranslate">
    <title>Reading Part 5 - Paket <?php echo $paket; ?></title>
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
        <h2>📖 Reading Section Part 5</h2>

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
        <div class="cards5">
            <form action="Reading_AP5.php" method="POST" onsubmit="window.finishExam()">

                <div class="isi-part5">
                    To: musicclub@school.edu<br>
                    From: ben.richards@school.edu<br>
                    Subject: Interest in Joining the Club<br>
                    <br>

                    Dear Music Club Members,
                    <br>

                    I am writing to express my

                    <select name="RA40" class="select-part5" data-item="RA40" required>
                        <option value="">(40) ....</option>
                        <?php echo renderSelectOptions($questions, 'RA40'); ?>
                    </select>

                    in joining the school music club. I have been playing the guitar for two years and I really enjoy

                    <select name="RA41" class="select-part5" data-item="RA41" required>
                        <option value="">(41) ....</option>
                        <?php echo renderSelectOptions($questions, 'RA41'); ?>
                    </select>

                    music with others.

                    I saw the poster about your meeting times, but I have a question.

                    <select name="RA42" class="select-part5" data-item="RA42" required>
                        <option value="">(42) ....</option>
                        <?php echo renderSelectOptions($questions, 'RA42'); ?>
                    </select>

                    my math class finishes at 3:30 PM on Tuesdays. Will it be a problem if I am

                    <select name="RA43" class="select-part5" data-item="RA43" required>
                        <option value="">(43) ....</option>
                        <?php echo renderSelectOptions($questions, 'RA43'); ?>
                    </select>


                    minutes late for the 3:30 club meeting?

                    I would also be very interested

                    <select name="RA44" class="select-part5" data-item="RA44" required>
                        <option value="">(44) ....</option>
                        <?php echo renderSelectOptions($questions, 'RA44'); ?>
                    </select>

                    in the school talent show next month if the club is planning to perform. Please let me know

                    <select name="RA45" class="select-part5" data-item="RA45" required>
                        <option value="">(45) ....</option>
                        <?php echo renderSelectOptions($questions, 'RA45'); ?>
                    </select>

                    that is a possibility.

                    Thank you for your time and consideration.

                    Best regards,
                    <br><br>
                </div>

                <!-- ============================================ -->
                <!-- TOMBOL SUBMIT -->
                <!-- ============================================ -->
                <div class="tbl-tbl">
                    <button type="submit">💾 Simpan Jawaban</button>
                </div>

            </form>
        </div>
        <!-- ============================================ -->
        <!-- CARD 2: NAVIGASI SOAL -->
        <!-- ============================================ -->
        <div class="cards3">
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
    <script src="../../js/Reading_AP5.js"></script>
    
    <script>
        // Set handlerUrl after Reading_AP5.js loads CONFIG
        CONFIG.handlerUrl = '../../service/audio_handler.php';
    </script>

</body>

</html>