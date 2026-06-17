<?php include 'includes/header.php'; ?>
<div class="container" style="max-width: 600px;">
    <h3 class="mb-3">Create New Packet Label</h3>
    <div class="card shadow-sm">
        <div class="card-body">
            <form action="api/generate_packet.php" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">GSM (e.g., 120, 150)</label>
                    <input type="number" name="gsm" class="form-control form-control-lg" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Size (e.g., 12x9)</label>
                    <input type="text" name="size" class="form-control form-control-lg" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Color</label>
                    <input type="text" name="color" class="form-control form-control-lg" required>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">Generate & Print Label</button>
            </form>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>