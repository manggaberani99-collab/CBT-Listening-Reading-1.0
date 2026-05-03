<?php
include "includes/Reading_BP5_logic.php";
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
            <form action="Reading_BP5.php" method="POST" onsubmit="window.finishExam()">

                    <div class="isi-part5">
                        To: All Students and Parents
                        <br>
                        From: Oakwood School Administration
                        <br>
                        Subject: Important Notice: School Closure
                        <br><br>
                        This is an important announcement for all students and parents. The school will be closed

                        <select name="RB40" class="select-part5" data-item="RB40" required>
                            <option value="">(40) ....</option>
                            <?php echo renderSelectOptions($questions, 'RB40'); ?>
                        </select>


                        next Monday, 15th October.

                        The closure is necessary

                        <select name="RB41" class="select-part5" data-item="RB41" required>
                            <option value="">(41) ....</option>
                            <?php echo renderSelectOptions($questions, 'RB41'); ?>
                        </select>

                        a public holiday. All school activities, including sports practices and club meetings, are cancelled for the day.

                        Teaching will continue

                        <select name="RB42" class="select-part5" data-item="RB42" required>
                            <option value="">(42) ....</option>
                            <?php echo renderSelectOptions($questions, 'RB42'); ?>
                        </select>

                        on Tuesday, 16th October. We encourage students to use this day off to rest and perhaps do some

                        <select name="RB43" class="select-part5" data-item="RB43" required>
                            <option value="">(43) ....</option>
                            <?php echo renderSelectOptions($questions, 'RB43'); ?>
                        </select>

                        reading.

                        We apologize for any inconvenience this may cause and thank you for your

                        <select name="RB44" class="select-part5" data-item="RB44" required>
                            <option value="">(44) ....</option>
                            <?php echo renderSelectOptions($questions, 'RB44'); ?>
                        </select>

                        Please do not

                        <select name="RB45" class="select-part5" data-item="RB45" required>
                            <option value="">(45) ....</option>
                            <?php echo renderSelectOptions($questions, 'RB45'); ?>
                        </select>

                        to contact the office if you have any questions.

                        The School Administration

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
    <script src="../../js/Reading_BP5.js"></script>
    
    <script>
        // Set handlerUrl after Reading_BP5.js loads CONFIG
        CONFIG.handlerUrl = '../../service/audio_handler.php';
    </script>

</body>

</html>