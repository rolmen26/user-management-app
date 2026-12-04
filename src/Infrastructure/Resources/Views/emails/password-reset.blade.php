<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #1f2937;">
    <h1 style="font-size: 20px;">Recuperación de contraseña</h1>
    <p>Recibimos una solicitud para restablecer la contraseña de su cuenta.</p>
    <p>
        <a href="{{ $resetUrl }}" style="display: inline-block; padding: 10px 16px; background: #1d4ed8; color: #fff; text-decoration: none; border-radius: 6px;">
            Restablecer contraseña
        </a>
    </p>
    <p>El enlace vence en {{ $ttlMinutes }} minutos y solo puede usarse una vez.</p>
    <p>Si usted no solicitó este cambio, ignore este mensaje.</p>
</body>
</html>
