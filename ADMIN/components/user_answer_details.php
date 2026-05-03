<?php
// Ambil ID dari parameter
$answer_id = $_GET['answer_id'] ?? 0;

if (!$answer_id) {
    die("ID jawaban tidak valid");
}

// Ambil data jawaban dengan informasi user dan soal
$sql = "
    SELECT 
        ua.id,
        ua.user_id,
        ua.paket,
        ua.part,
        ua.item_code,
        ua.user_answer,
        ua.created_at,
        u.username,
        u.namalengkap,
        u.email,
        u.asalsekolah,
        u.kelas,
        u.sex,
        COALESCE(rq.correct_answer, lq.correct_answer) as correct_answer,
        CASE WHEN ua.user_answer = COALESCE(rq.correct_answer, lq.correct_answer) THEN 'Benar' ELSE 'Salah' END as status,
        rq.question_text,
        rq.option_a,
        rq.option_b,
        rq.option_c,
        rq.option_d,
        lq.question_text as listening_question,
        lq.option_a as listening_option_a,
        lq.option_b as listening_option_b,
        lq.option_c as listening_option_c,
        lq.option_d as listening_option_d
    FROM user_answers ua
    LEFT JOIN users u ON ua.user_id = u.id
    LEFT JOIN reading_question rq ON ua.item_code = rq.item_code AND ua.paket = rq.paket AND ua.part = rq.part
    LEFT JOIN listening_question lq ON ua.item_code = lq.item_code AND ua.paket = lq.paket AND ua.part = lq.part
    WHERE ua.id = ?
";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "i", $answer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    die("Data jawaban tidak ditemukan");
}

// Tentukan jenis soal (Reading atau Listening)
$is_reading = strpos($data['part'], 'R') !== false;
$is_listening = strpos($data['part'], 'L') !== false;
?>

<div class="card">
    <div class="card-header">
        <h4>Detail Jawaban Individual</h4>
    </div>
    <div class="card-body">
        <!-- Info User -->
        <div class="alert alert-info mb-4">
            <h5><i class="bi bi-person-circle"></i> Informasi User</h5>
            <div class="row mt-3">
                <div class="col-md-6">
                    <p><strong>ID User:</strong> <?php echo $data['user_id']; ?></p>
                    <p><strong>Nama Lengkap:</strong> <?php echo htmlspecialchars($data['namalengkap']); ?></p>
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($data['username']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($data['email']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Sekolah:</strong> <?php echo htmlspecialchars($data['asalsekolah']); ?></p>
                    <p><strong>Kelas:</strong> <?php echo htmlspecialchars($data['kelas']); ?></p>
                    <p><strong>Jenis Kelamin:</strong> <?php echo htmlspecialchars($data['sex']); ?></p>
                    <p><strong>Waktu Jawab:</strong> <?php echo $data['created_at']; ?></p>
                </div>
            </div>
        </div>

        <!-- Info Soal -->
        <div class="alert alert-warning mb-4">
            <h5><i class="bi bi-file-earmark-text"></i> Informasi Soal</h5>
            <div class="row mt-3">
                <div class="col-md-6">
                    <p><strong>Paket:</strong> <span class="badge bg-primary"><?php echo $data['paket']; ?></span></p>
                    <p><strong>Part:</strong> <span class="badge bg-secondary"><?php echo $data['part']; ?></span></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Item Code:</strong> <span class="badge bg-info"><?php echo $data['item_code']; ?></span></p>
                </div>
            </div>
        </div>

        <!-- Detail Soal -->
        <?php if ($is_reading && $data['question_text']): ?>
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5>Soal Reading</h5>
                </div>
                <div class="card-body">
                    <p><?php echo htmlspecialchars($data['question_text']); ?></p>
                    
                    <h6 class="mt-4">Pilihan Jawaban:</h6>
                    <div class="mt-3">
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'A' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'A' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>A.</strong> <?php echo htmlspecialchars($data['option_a']); ?>
                                <?php if ($data['correct_answer'] === 'A'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'B' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'B' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>B.</strong> <?php echo htmlspecialchars($data['option_b']); ?>
                                <?php if ($data['correct_answer'] === 'B'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'C' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'C' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>C.</strong> <?php echo htmlspecialchars($data['option_c']); ?>
                                <?php if ($data['correct_answer'] === 'C'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'D' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'D' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>D.</strong> <?php echo htmlspecialchars($data['option_d']); ?>
                                <?php if ($data['correct_answer'] === 'D'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($is_listening && $data['listening_question']): ?>
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5>Soal Listening</h5>
                </div>
                <div class="card-body">
                    <p><?php echo htmlspecialchars($data['listening_question']); ?></p>
                    
                    <h6 class="mt-4">Pilihan Jawaban:</h6>
                    <div class="mt-3">
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'A' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'A' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>A.</strong> <?php echo htmlspecialchars($data['listening_option_a']); ?>
                                <?php if ($data['correct_answer'] === 'A'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'B' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'B' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>B.</strong> <?php echo htmlspecialchars($data['listening_option_b']); ?>
                                <?php if ($data['correct_answer'] === 'B'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'C' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'C' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>C.</strong> <?php echo htmlspecialchars($data['listening_option_c']); ?>
                                <?php if ($data['correct_answer'] === 'C'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="form-check mb-2 <?php echo $data['correct_answer'] === 'D' ? 'border border-success p-2 rounded' : ''; ?>">
                            <input class="form-check-input" type="radio" disabled <?php echo $data['user_answer'] === 'D' ? 'checked' : ''; ?>>
                            <label class="form-check-label">
                                <strong>D.</strong> <?php echo htmlspecialchars($data['listening_option_d']); ?>
                                <?php if ($data['correct_answer'] === 'D'): ?>
                                    <span class="badge bg-success ms-2">Jawaban Benar</span>
                                <?php endif; ?>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Hasil Jawaban -->
        <div class="card <?php echo $data['status'] === 'Benar' ? 'border-success' : 'border-danger'; ?> mb-4">
            <div class="card-header <?php echo $data['status'] === 'Benar' ? 'bg-success' : 'bg-danger'; ?> text-white">
                <h5>Hasil Jawaban</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 text-center">
                        <h6>Jawaban User</h6>
                        <div style="font-size: 48px; font-weight: bold; color: <?php echo $data['status'] === 'Benar' ? '#28a745' : '#dc3545'; ?>;">
                            <?php echo $data['user_answer'] ?: '-'; ?>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <h6>Jawaban Benar</h6>
                        <div style="font-size: 48px; font-weight: bold; color: #28a745;">
                            <?php echo $data['correct_answer'] ?: '-'; ?>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <h6>Status</h6>
                        <?php if ($data['status'] === 'Benar'): ?>
                            <div style="font-size: 48px; color: #28a745;">✓</div>
                            <span class="badge bg-success" style="font-size: 16px;">BENAR</span>
                        <?php else: ?>
                            <div style="font-size: 48px; color: #dc3545;">✗</div>
                            <span class="badge bg-danger" style="font-size: 16px;">SALAH</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Kembali -->
        <div class="mt-4">
            <a href="app.php?table=user_answers" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke User Answers
            </a>
        </div>
    </div>
</div>

<!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">