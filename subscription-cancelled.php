<?php
$error_message = $_GET['error'] ?? 'Subscription was not completed.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Cancelled - Anchor Dance & Fitness</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .cancel-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            margin: 0 auto;
        }
        .cancel-header {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .cancel-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .cancel-body {
            padding: 2rem;
            text-align: center;
        }
        .btn-custom {
            background: linear-gradient(135deg, #ea3835, #f89b46);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            margin: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="cancel-card">
            <div class="cancel-header">
                <i class="fas fa-times-circle cancel-icon"></i>
                <h2 class="mb-0">Subscription Cancelled</h2>
            </div>
            <div class="cancel-body">
                <h4 class="mb-3">No worries!</h4>
                <p><?php echo htmlspecialchars($error_message); ?></p>
                <p>You can try again whenever you're ready.</p>
                
                <div class="mt-4">
                    <a href="subscription-payment.html" class="btn btn-custom">
                        <i class="fas fa-redo me-2"></i>Try Again
                    </a>
                    <a href="index.html" class="btn btn-secondary">
                        <i class="fas fa-home me-2"></i>Go Home
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

