
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Página no encontrada | ProStock</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #1e293b;
            padding: 20px;
        }

        .error-container {
            background: #ffffff;
            max-width: 520px;
            width: 100%;
            padding: 50px 35px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.08);
        }

        .brand {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 2px;
            color: #0f172a;
            margin-bottom: 30px;
        }

        .error-icon {
            font-size: 65px;
            margin-bottom: 15px;
        }

        .error-code {
            font-size: 64px;
            font-weight: 800;
            color: #2563eb;
            margin-bottom: 10px;
        }

        h1 {
            font-size: 25px;
            margin-bottom: 15px;
        }

        p {
            color: #64748b;
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .btn {
            display: inline-block;
            padding: 13px 25px;
            border-radius: 8px;
            background: #0f172a;
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn:hover {
            background: #334155;
            transform: translateY(-2px);
        }

        .footer {
            margin-top: 30px;
            font-size: 12px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <div class="error-container">

        <div class="brand">PROSTOCK</div>

        <div class="error-icon">🔎</div>

        <div class="error-code">404</div>

        <h1>Página no encontrada</h1>

        <p>
            Lo sentimos, la página o el recurso que intentas consultar
            no existe, pudo haber sido movido o ya no está disponible.
            Verifica la dirección e intenta nuevamente.
        </p>

        <a href="{{ route('dashboard') }}" class="btn">
            Volver al inicio
        </a>

        <div class="footer">
            Sistema PROSERVE
        </div>

    </div>

</body>
</html>
