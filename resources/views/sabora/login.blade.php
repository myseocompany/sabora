<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingreso | Sabora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,700&family=Outfit:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --font-sans: 'DM Sans', sans-serif;
            --font-display: 'Outfit', sans-serif;
            --background: 0 0% 10%;
            --foreground: 0 0% 96%;
            --primary: 43 99% 48%;
            --primary-foreground: 0 0% 10%;
            --secondary: 0 0% 15%;
            --muted-foreground: 0 0% 67%;
            --border: 0 0% 24%;
            --ring: 43 99% 48%;
            --info: 213 98% 40%;
            --success: 136.8 98% 40%;
            --destructive: 359.5 50.8% 49.4%;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100svh;
            font-family: var(--font-sans);
            color: hsl(var(--foreground));
            background: hsl(var(--background));
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        h1,
        h2 {
            margin: 0;
            font-family: var(--font-display);
            letter-spacing: -0.02em;
        }

        .screen {
            min-height: 100svh;
            display: flex;
            flex-direction: column;
        }

        .hero {
            display: none;
            align-items: center;
            justify-content: center;
            background: hsl(var(--primary));
            color: hsl(var(--primary-foreground));
            padding: 3rem;
        }

        .hero-inner {
            max-width: 40rem;
        }

        .hero svg {
            width: 4rem;
            height: 4rem;
            margin-bottom: 1.8rem;
        }

        .hero h1 {
            font-size: clamp(2.4rem, 4.7vw, 4.6rem);
            line-height: 1.02;
            margin-bottom: 1rem;
        }

        .hero p {
            font-size: 1.12rem;
            line-height: 1.6;
            opacity: 0.94;
            max-width: 45ch;
        }

        .form-wrap {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 1.2rem;
            background:
                radial-gradient(circle at 10% 20%, hsl(var(--primary) / 0.13), transparent 26%),
                radial-gradient(circle at 100% 0, hsl(var(--primary) / 0.1), transparent 36%),
                hsl(var(--background));
        }

        .panel {
            width: min(430px, 100%);
            border: 1px solid hsl(var(--border) / 0.55);
            border-radius: 1.5rem;
            background: hsl(var(--background) / 0.82);
            backdrop-filter: blur(12px);
            box-shadow: 0 20px 26px -10px rgba(15, 23, 42, 0.17);
            padding: 1.5rem;
        }

        .panel-head {
            text-align: center;
            margin-bottom: 1.12rem;
        }

        .panel-brand {
            color: hsl(var(--primary));
            font-family: var(--font-display);
            font-size: 2.2rem;
            line-height: 1;
            margin-bottom: 0.35rem;
        }

        .panel-head h2 {
            font-size: 1.7rem;
            margin-bottom: 0.16rem;
        }

        .panel-head p {
            margin: 0;
            color: hsl(var(--muted-foreground));
            font-size: 0.93rem;
        }

        label {
            display: block;
            margin: 0.95rem 0 0.35rem;
            font-size: 0.81rem;
            color: hsl(var(--muted-foreground));
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
        }

        input {
            width: 100%;
            border: 1px solid hsl(var(--border));
            border-radius: 0.85rem;
            background: hsl(var(--background) / 0.9);
            color: hsl(var(--foreground));
            font: inherit;
            min-height: 3rem;
            padding: 0.64rem 0.8rem;
            outline: none;
        }

        input:focus {
            border-color: hsl(var(--ring));
            box-shadow: 0 0 0 3px hsl(var(--ring) / 0.18);
        }

        .btn {
            width: 100%;
            margin-top: 1rem;
            min-height: 3rem;
            border: 1px solid hsl(var(--primary) / 0.28);
            border-radius: 0.9rem;
            background: hsl(var(--primary));
            color: hsl(var(--primary-foreground));
            font: inherit;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.18s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .hint {
            margin-top: 0.9rem;
            border: 1px solid hsl(var(--border));
            border-radius: 0.8rem;
            background: hsl(var(--secondary));
            color: hsl(var(--muted-foreground));
            padding: 0.68rem 0.74rem;
            font-size: 0.86rem;
        }

        .error {
            margin-bottom: 0.5rem;
            border: 1px solid #f4b3ba;
            border-radius: 0.8rem;
            background: #feeaec;
            color: #9a2232;
            font-size: 0.9rem;
            padding: 0.64rem 0.74rem;
        }

        @media (min-width: 980px) {
            .screen {
                flex-direction: row;
            }

            .hero {
                width: 58%;
                display: flex;
            }

            .form-wrap {
                width: 42%;
            }
        }
    </style>
</head>
<body>
<div class="screen">
    <section class="hero">
        <div class="hero-inner">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8"></path>
                <path d="M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7"></path>
                <path d="m2.1 21.8 6.4-6.3"></path>
                <path d="m19 5-7 7"></path>
            </svg>
            <h1>Gestiona tu restaurante con claridad.</h1>
            <p>
                Sabora POS te ayuda a tomar pedidos más rápido, administrar mesas de forma eficiente y atender mejor a tus clientes.
            </p>
        </div>
    </section>

    <section class="form-wrap">
        <form method="POST" action="{{ route('web.login.store') }}" class="panel">
            @csrf
            <div class="panel-head">
                <div class="panel-brand">Sabora</div>
                <h2>Iniciar Sesión</h2>
                <p>Ingresa tus datos para acceder a Sabora</p>
            </div>

            @if($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <label for="email">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email', 'admin@sabora.test') }}" placeholder="chef@sabora.com" required autofocus>

            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" value="password" required>

            <button class="btn" type="submit">Entrar a Sabora</button>

            <div class="hint">
                Acceso demo: <strong>admin@sabora.test</strong> / <strong>password</strong>
            </div>
        </form>
    </section>
</div>
</body>
</html>
