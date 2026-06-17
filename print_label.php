<?php include 'includes/header.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<div class="container text-center">
    <div id="print-area" class="border border-dark p-3 mb-4 bg-white d-inline-block text-start" style="width: 320px;">
        <h5 class="text-center fw-bold border-bottom pb-2">TARPAULIN PACKET</h5>
        <div id="qrcode" class="d-flex justify-content-center my-3"></div>
        <p class="mb-1"><strong>ID:</strong> <?= htmlspecialchars($_GET['qr_id']) ?></p>
        <p class="mb-1"><strong>GSM:</strong> <?= htmlspecialchars($_GET['gsm']) ?></p>
        <p class="mb-1"><strong>Size:</strong> <?= htmlspecialchars($_GET['size']) ?></p>
        <p class="mb-0"><strong>Color:</strong> <?= htmlspecialchars($_GET['color']) ?></p>
    </div>

    <br>
    <button onclick="window.print()" class="btn btn-success btn-lg px-5 me-2">🖨️ Print Label</button>
    <a href="generate.php" class="btn btn-secondary btn-lg">Back to Production</a>
</div>

<script>
    // Tell the JS library to draw the QR code for our specific ID
    new QRCode(document.getElementById("qrcode"), {
        text: "<?= htmlspecialchars($_GET['qr_id']) ?>",
        width: 150,
        height: 150
    });
</script>

<style>
    /* Print Styles: Hide the website, show only the label */
    @media print {
        body * { visibility: hidden; background: #fff; }
        #print-area, #print-area * { visibility: visible; }
        #print-area { position: absolute; left: 0; top: 0; border: none !important; }
        .navbar, .btn { display: none; }
    }
</style>
<?php include 'includes/footer.php'; ?>