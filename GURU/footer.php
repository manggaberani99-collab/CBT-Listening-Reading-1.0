<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

<style>
footer{
    background-color: #1b1b1b; 
    color: white;
    padding: 20px 0;
    text-align: center;
    font-family: Arial, sans-serif;
}

.footer-bottom{
    background-color: #0099ff;
    width: 60%;
    margin: 0 auto;
    padding: 10px 0;
    border-radius: 8px;
    box-shadow: 0 0 10px #0099ff;

}

.copyright {
    margin: 0;
    font-size: 14px;
    letter-spacing: 0.5px;

}

/* =========================================================
    RESPONSIVE
   ========================================================= */

@media (max-width: 480px) {

    .footer-bottom{
        width: 90%;
    }

    .copyright {
        font-size: 12px;
    }

}
</style>

</head>
<body>

<footer>
    <div class="footer-bottom">
        <p class="copyright">
            &copy; <?php echo date('Y'); ?> dibuat oleh Andi Abdurrahman Manggaberani.
        </p>
    </div>
</footer>

</body>
</html>