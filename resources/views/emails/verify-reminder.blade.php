<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
            line-height: 1.6;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 30px;
            text-align: center;
        }
        .header h1 {
            color: #ffffff;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .message {
            color: #666;
            font-size: 16px;
            margin-bottom: 30px;
            line-height: 1.8;
        }
        .button-container {
            text-align: center;
            margin: 35px 0;
        }
        .verify-button {
            display: inline-block;
            padding: 16px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        .verify-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            margin: 25px 0;
            border-radius: 4px;
        }
        .info-box p {
            color: #555;
            font-size: 14px;
            margin: 0;
        }
        .footer {
            background: #f8f9fa;
            padding: 30px;
            text-align: center;
            border-top: 1px solid #eee;
        }
        .footer p {
            color: #999;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
        @media only screen and (max-width: 600px) {
            .header h1 {
                font-size: 24px;
            }
            .content {
                padding: 30px 20px;
            }
            .verify-button {
                padding: 14px 30px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>📧 Email Verification</h1>
            <p>One step away from getting started</p>
        </div>

        <div class="content">
            <div class="greeting">Hello {{ $user->name }},</div>

            <p class="message">
                Thank you for joining us! We're excited to have you on board.
                To ensure the security of your account and unlock all features,
                we need you to verify your email address.
            </p>

            <div class="button-container">
                <a href="{{ url('/email/verify') }}" class="verify-button">
                    Verify Email Address
                </a>
            </div>

            <div class="info-box">
                <p>
                    <strong>Why verify?</strong><br>
                    Email verification helps us ensure that you have access to your account
                    and can receive important updates and notifications.
                </p>
            </div>

            <p class="message" style="margin-top: 30px; font-size: 14px; color: #999;">
                If you didn't create an account with us, you can safely ignore this email.
            </p>
        </div>

        <div class="footer">
            <p>© {{ date('Y') }} Your App Name. All rights reserved.</p>
            {{-- <p>Need help? <a href="{{ url('/contact') }}">Contact Support</a></p> --}}
        </div>
    </div>
</body>
</html>
