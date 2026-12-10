
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun | PROVESTA</title>

    <style>
        :root {
            --navy: #111A35;
            --cream: #F3EDCC;
            --brown: #493923;
            --rose: #D7A6A0;
            --white: #FFFFFF;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: var(--cream);
            color: var(--navy);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 35px 20px 20px;
        }

        .container {
            width: 100%;
            max-width: 430px;
        }

        /* BRAND */
        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo {
            width: 115px;
            height: 115px;
            margin: 0 auto 12px;
            background: var(--white);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 5px 18px rgba(17, 26, 53, 0.10);
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand h1 {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: 2px;
            color: var(--navy);
            margin-bottom: 7px;
        }

        .brand .tagline {
            font-size: 14px;
            font-weight: 600;
            color: var(--brown);
            letter-spacing: 0.5px;
        }

        .brand .description {
            font-size: 12px;
            color: var(--brown);
            margin-top: 7px;
            line-height: 1.6;
        }

        /* REGISTER CARD */
        .register-card {
            background: var(--white);
            padding: 32px 30px;
            border-radius: 22px;
            box-shadow: 0 12px 35px rgba(17, 26, 53, 0.10);
        }

        .register-card h2 {
            font-size: 21px;
            color: var(--navy);
            margin-bottom: 8px;
        }

        .register-card .subtitle {
            font-size: 13px;
            color: #77716B;
            margin-bottom: 22px;
            line-height: 1.5;
        }

        /* FORM */
        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--brown);
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid var(--rose);
            border-radius: 10px;
            background: #F4F6FC;
            color: var(--navy);
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        input:focus {
            border-color: var(--navy);
            box-shadow: 0 0 0 3px rgba(17, 26, 53, 0.09);
        }

        input::placeholder {
            color: #9996A0;
        }

        .helper-text {
            display: block;
            margin-top: 6px;
            color: #77716B;
            font-size: 11px;
        }

        /* ERROR */
        .error-box {
            background: #FFF1F0;
            border: 1px solid #E7B5B0;
            color: #A33D38;
            border-radius: 9px;
            padding: 12px 15px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .error-box ul {
            padding-left: 18px;
        }

        /* BUTTON */
        .register-button {
            width: 100%;
            border: none;
            border-radius: 10px;
            background: var(--navy);
            color: var(--white);
            padding: 14px;
            margin-top: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .register-button:hover {
            background: #253253;
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(17, 26, 53, 0.18);
        }

        /* LOGIN LINK */
        .login-link {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
            color: #77716B;
        }

        .login-link a {
            color: var(--navy);
            font-weight: 700;
            text-decoration: none;
        }

        .login-link a:hover {
            color: var(--brown);
            text-decoration: underline;
        }

        /* FOOTER */
        .footer {
            text-align: center;
            margin-top: 25px;
            color: var(--brown);
            font-size: 11px;
            line-height: 1.7;
        }

        .footer strong {
            color: var(--navy);
        }

        /* RESPONSIVE */
        @media (max-width: 480px) {
            body {
                padding: 25px 16px;
            }

            .logo {
                width: 100px;
                height: 100px;
            }

            .brand h1 {
                font-size: 27px;
            }

            .register-card {
                padding: 28px 23px;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <!-- BRAND PROVESTA -->
        <header class="brand">

            <div class="logo">
                <img
                    src="{{ asset('images/logo provesta.png') }}"
                    alt="Logo PROVESTA"
                >
            </div>

            <h1>PROVESTA</h1>

            <p class="tagline">
                PROPERTY INVESTMENT MANAGEMENT
            </p>

            <p class="description">
                Integrated Property Project Management System
            </p>

        </header>

        <!-- REGISTER FORM -->
        <main class="register-card">

            <h2>Buat Akun Baru</h2>

            <p class="subtitle">
                Daftarkan akun Anda untuk mulai menggunakan layanan PROVESTA.
            </p>

            @if ($errors->any())
                <div class="error-box" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('register.submit') }}"
            >
                @csrf

                <!-- NAMA -->
                <div class="form-group">
                    <label for="name">Nama Lengkap</label>

                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        required
                    >
                </div>

                <!-- EMAIL -->
                <div class="form-group">
                    <label for="email">Email</label>

                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="contoh@email.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <!-- NOMOR HP -->
                <div class="form-group">
                    <label for="phone">Nomor HP</label>

                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        placeholder="Contoh: 081234567890"
                        autocomplete="tel"
                        required
                    >
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label for="password">Kata Sandi</label>

                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Buat kata sandi"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >

                    <small class="helper-text">
                        Minimal 8 karakter.
                    </small>
                </div>

                <!-- KONFIRMASI PASSWORD -->
                <div class="form-group">
                    <label for="password_confirmation">
                        Konfirmasi Kata Sandi
                    </label>

                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        placeholder="Masukkan ulang kata sandi"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="register-button">
                    Daftar Sekarang
                </button>

            </form>

            <div class="login-link">
                Sudah punya akun?
                <a href="{{ route('login') }}">
                    Masuk di sini
                </a>
            </div>

        </main>

        <!-- FOOTER -->
        <footer class="footer">
            <strong>© 2026 PROVESTA</strong>
            <br>
            Property Investment Management
            <br>
            All Rights Reserved.
        </footer>

    </div>

</body>
</html>
