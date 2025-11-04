<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Cancelled - Anchor Dance & Fitness</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .cancelled-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }
        
        .cancelled-header {
            background: linear-gradient(135deg, #dc3545, #fd7e14);
            color: white;
            padding: 40px 30px;
        }
        
        .cancelled-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .cancelled-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .cancelled-header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .cancelled-body {
            padding: 40px 30px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin: 25px 0;
            text-align: left;
        }
        
        .info-box h3 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .info-list {
            list-style: none;
            padding: 0;
        }
        
        .info-list li {
            padding: 10px 0;
            border-bottom: 1px solid #e1e5e9;
            display: flex;
            align-items: center;
        }
        
        .info-list li:last-child {
            border-bottom: none;
        }
        
        .info-list li::before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #ea3835, #f89b46);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            margin: 10px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(234, 56, 53, 0.3);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .contact-info {
            background: #e3f2fd;
            border-radius: 15px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .contact-info h4 {
            color: #1976d2;
            margin-bottom: 15px;
        }
        
        .contact-info p {
            color: #666;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="cancelled-container">
        <div class="cancelled-header">
            <div class="cancelled-icon">❌</div>
            <h1>Payment Cancelled</h1>
            <p>Don't worry, you can try again anytime</p>
        </div>
        
        <div class="cancelled-body">
            <h2>What happened?</h2>
            
            <div class="info-box">
                <h3>Common Reasons</h3>
                <ul class="info-list">
                    <li>Payment was cancelled by you</li>
                    <li>Session expired due to inactivity</li>
                    <li>Technical issues during payment</li>
                    <li>Card was declined by your bank</li>
                </ul>
            </div>
            
            <div class="contact-info">
                <h4>Need Help?</h4>
                <p>If you're having trouble with payments, we're here to help!</p>
                <p><strong>Email:</strong> info@anchorsports.se</p>
            </div>
            
            <p style="color: #666; margin-bottom: 30px;">
                You can try again with the same or different payment method. Your class registration is not confirmed until payment is completed.
            </p>
            
            <div>
                <a href="payment.html" class="btn">Try Again</a>
                <a href="mailto:info@anchorsports.se" class="btn btn-secondary">Contact Support</a>
            </div>
        </div>
    </div>
</body>
</html>
