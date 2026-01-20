<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Restaurant Account Created</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 20px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1); }
        .header { text-align: center; padding: 15px; border-bottom: 1px solid #ddd; }
        .content { padding: 20px; color: #333; font-size: 16px; }
        .footer { text-align: center; font-size: 14px; color: #555; padding: 10px; border-top: 1px solid #ddd; }
        .btn { background-color: #324ba6; color: #fff; padding: 10px 15px; border-radius: 5px; text-decoration: none; display: inline-block; margin-top: 10px; }
        .logo { max-width: 150px; display: block; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="{{ asset('admin-assets/assets/img/tapgo.png') }}" alt="TapGo Logo" class="logo">
        </div>
        <div class="content">
            <p>Dear {{ $vendor->name }},</p>
            <p>We are pleased to inform you that your restaurant account has been successfully created. You can now log in and manage your account using the credentials below:</p>
            
            <p><strong>Username (Email):</strong> {{ $vendor->email }}</p>
            <p><strong>Password:</strong> {{ $password }}</p>

            <p>Please use the following link to log in:</p>
            <p><a href="{{ url('/vendor') }}" class="btn">Login Now</a></p>

            <p>For security reasons, we recommend changing your password after logging in.</p>

            <p>From,<br><strong>{{ config('app.name') }}</strong></p>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }} | All Rights Reserved
        </div>
    </div>
</body>
</html>
