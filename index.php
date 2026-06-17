<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESSEN Speciality Films - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        /* Custom styling matching your uploaded design */
        body { 
            background-color: #6b46c1; /* The purple background */ 
        }
        
        .navbar { 
            border-bottom: 1px solid white; 
        }

        .dashboard-card {
            background-color: #d1d5db; /* Light gray background */
            color: #dc3545; /* Red text */
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            height: 140px;
            text-decoration: none;
            transition: transform 0.2s, box-shadow 0.2s;
            border: none;
        }

        /* Add a slight hover effect so users know it is clickable */
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2) !important;
            color: #c82333;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-dark" style="background-color: #6b46c1;">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center fw-bold" href="index.php">
            <div style="width: 35px; height: 35px; background-color: #d1d5db; border-radius: 50%; margin-right: 15px;"></div>
            ESSEN SPECIALITY FILMS
        </a>
    </div>
</nav>

<div class="container mt-5">
    <div class="row g-4">
        
        <div class="col-md-4 col-sm-6">
            <a href="generate.php" class="card dashboard-card shadow text-center d-flex align-items-center justify-content-center">
                <div class="card-body d-flex align-items-center justify-content-center w-100">
                    <h5 class="mb-0">QR Generate</h5>
                </div>
            </a>
        </div>

        <div class="col-md-4 col-sm-6">
            <a href="dispatch_order.php" class="card dashboard-card shadow text-center d-flex align-items-center justify-content-center">
                <div class="card-body d-flex align-items-center justify-content-center w-100">
                    <h5 class="mb-0">Dispatch Order</h5>
                </div>
            </a>
        </div>

        <div class="col-md-4 col-sm-6">
            <a href="history.php" class="card dashboard-card shadow text-center d-flex align-items-center justify-content-center">
                <div class="card-body d-flex align-items-center justify-content-center w-100">
                    <h5 class="mb-0">Dispatch History</h5>
                </div>
            </a>
        </div>

        <div class="col-md-4 col-sm-6">
            <a href="reports.php" class="card dashboard-card shadow text-center d-flex align-items-center justify-content-center">
                <div class="card-body d-flex align-items-center justify-content-center w-100">
                    <h5 class="mb-0">Reports</h5>
                </div>
            </a>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>