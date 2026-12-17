
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Error interno | ProStock</title>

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
            width: 85px;
            height: 85px;
            margin: 0 auto 25px;
            border-radius: 50%;
            background: #ffedd5;
            color: #ea580c;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            font-weight: bold;
        }

        .error-code {
            font-size: 64px;
            font-weight: 800;
            color: #ea580c;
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

        <div class="error-icon">!</div>

        <div class="error-code">500</div>

        <h1>Error interno del servidor</h1>

        <p>
            Lo sentimos, ocurrió un problema inesperado al procesar
            tu solicitud. Nuestro sistema no pudo completar esta operación.
            Intenta nuevamente más tarde o comunícate con el administrador.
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
