<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FarmBook — Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a3c1a 0%, #2d5a27 50%, #4a7c40 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 420px;
            padding: 40px;
        }
        .logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .logo i {
            font-size: 2.5rem;
            color: #2d5a27;
        }
        .logo h1 {
            font-size: 1.6rem;
            font-weight: 700;
            color: #1a3c1a;
            margin-top: 8px;
        }
        .logo p {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 4px;
        }
        .tabs {
            display: flex;
            border-bottom: 2px solid #e5e7eb;
            margin-bottom: 28px;
        }
        .tab-btn {
            flex: 1;
            padding: 10px;
            background: none;
            border: none;
            font-size: 0.95rem;
            font-weight: 600;
            color: #9ca3af;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }
        .tab-btn.active {
            color: #2d5a27;
            border-bottom-color: #2d5a27;
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .form-group { margin-bottom: 18px; }
        label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: border-color 0.2s;
            outline: none;
        }
        input:focus { border-color: #2d5a27; }
        .error {
            color: #dc2626;
            font-size: 0.8rem;
            margin-top: 4px;
        }
        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 20px;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: #2d5a27;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn:hover { background: #1a3c1a; }
        .forgot {
            text-align: center;
            margin-top: 14px;
            font-size: 0.82rem;
        }
        .forgot a { color: #2d5a27; text-decoration: none; }
        .forgot a:hover { text-decoration: underline; }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #dc2626;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.85rem;
            margin-bottom: 18px;
        }
        .alert-success {
            background: #f0fdf4;
            border: 1px solid #86efac;
            color: #166534;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.85rem;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo">
            <i class="fas fa-leaf"></i>
            <h1>FarmBook</h1>
            <p>Farm Bookkeeping & Management</p>
        </div>

        @if (session('status'))
            <div class="alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="tabs">
            <button class="tab-btn {{ $errors->getBag('register')->isEmpty() ? 'active' : '' }}" onclick="switchTab('login')">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
            <button class="tab-btn {{ $errors->getBag('register')->isNotEmpty() ? 'active' : '' }}" onclick="switchTab('register')">
                <i class="fas fa-user-plus"></i> Register
            </button>
        </div>

        {{-- LOGIN FORM --}}
        <div class="tab-content {{ $errors->getBag('register')->isEmpty() ? 'active' : '' }}" id="tab-login">
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group">
                    <label for="login_email">Email Address</label>
                    <input type="email" id="login_email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label for="login_password">Password</label>
                    <input type="password" id="login_password" name="password" required autocomplete="current-password">
                    @error('password') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="remember">
                    <input type="checkbox" id="remember_me" name="remember">
                    <label for="remember_me" style="margin:0; font-weight:400;">Remember me</label>
                </div>
                <button type="submit" class="btn">Log In</button>
                @if (Route::has('password.request'))
                    <div class="forgot">
                        <a href="{{ route('password.request') }}">Forgot your password?</a>
                    </div>
                @endif
            </form>
        </div>

        {{-- REGISTER FORM --}}
        <div class="tab-content {{ $errors->getBag('register')->isNotEmpty() ? 'active' : '' }}" id="tab-register">
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="form-group">
                    <label for="reg_name">Full Name</label>
                    <input type="text" id="reg_name" name="name" value="{{ old('name') }}" required autocomplete="name">
                    @error('name') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label for="reg_email">Email Address</label>
                    <input type="email" id="reg_email" name="email" value="{{ old('email') }}" required autocomplete="username">
                    @error('email') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label for="reg_password">Password</label>
                    <input type="password" id="reg_password" name="password" required autocomplete="new-password" minlength="8" maxlength="64">
                    <div style="font-size:0.78rem; color:#6b7280; margin-top:4px;">Minimum 8 characters</div>
                    @error('password') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="form-group">
                    <label for="reg_password_confirmation">Confirm Password</label>
                    <input type="password" id="reg_password_confirmation" name="password_confirmation" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn">Create Account</button>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>