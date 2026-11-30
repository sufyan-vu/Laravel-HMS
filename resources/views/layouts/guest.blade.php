<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Hospital Operations System')</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Arial, sans-serif;
            color: #263445;
            background: #edf2f6;
        }

        button, input {
            font: inherit;
        }

        .guest-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 38px;
            background: #fff;
            border: 1px solid #e1e7ed;
            border-radius: 10px;
            box-shadow: 0 8px 30px rgba(30, 50, 70, .07);
        }

        .brand {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-mark {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #e8f1f8;
            color: #24618a;
            font-size: 27px;
            font-weight: 700;
        }

        .brand h1 {
            margin: 0;
            font-size: 21px;
            font-weight: 650;
            color: #20364a;
        }

        .brand p {
            margin: 7px 0 0;
            color: #778594;
            font-size: 13px;
        }

        .form-heading {
            margin-bottom: 22px;
        }

        .form-heading h2 {
            margin: 0 0 6px;
            font-size: 19px;
        }

        .form-heading p {
            margin: 0;
            font-size: 13px;
            color: #7a8794;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            height: 43px;
            padding: 0 12px;
            border: 1px solid #d8e0e7;
            border-radius: 6px;
            outline: none;
            color: #263445;
        }

        .form-group input:focus {
            border-color: #397ca8;
            box-shadow: 0 0 0 3px rgba(57, 124, 168, .10);
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 2px 0 21px;
            color: #647382;
            font-size: 13px;
        }

        .remember input {
            accent-color: #286b96;
        }

        .login-button {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 6px;
            background: #286b96;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .login-button:hover {
            background: #205879;
        }

        .error-message {
            margin-top: 6px;
            color: #c0392b;
            font-size: 12px;
        }

        .login-error {
            margin-bottom: 18px;
            padding: 11px 13px;
            border: 1px solid #f0c7c3;
            border-radius: 6px;
            background: #fff5f4;
            color: #a93226;
            font-size: 13px;
        }

        .guest-footer {
            margin-top: 27px;
            text-align: center;
            color: #929eaa;
            font-size: 11px;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 28px 22px;
            }
        }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>
