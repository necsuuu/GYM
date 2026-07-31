<?php
require_once __DIR__ . '/../config/database.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PROFIT GYM - Check-in</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏋️</text></svg>">
</head>
<body>
    <div class="kiosk-container">
        <div class="kiosk-bg"></div>
        <div class="kiosk-overlay"></div>

        <div class="kiosk-card animate-fade-in">
            <div class="auth-logo" style="margin-bottom: 12px;">PRO<span class="highlight">FIT</span></div>
            <p class="auth-subtitle">BIENVENIDO</p>
            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 32px;">INGRESE SU DNI PARA CONTINUAR</p>

            <form id="checkinForm" onsubmit="return false;">
                <input type="text" id="dniInput" class="dni-input" placeholder="DNI" maxlength="10" inputmode="numeric" autofocus autocomplete="off">

                <button type="button" class="btn btn-primary" style="margin-top: 24px;" onclick="checkIn()">
                    ENTRAR
                </button>
            </form>

            <div id="checkinResult" class="checkin-result"></div>

            <div style="display: flex; justify-content: center; gap: 8px; margin-top: 32px;">
                <div style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary);"></div>
                <div style="width: 8px; height: 8px; border-radius: 50%; background: var(--text-muted);"></div>
            </div>
        </div>
    </div>

    <script>
        const dniInput = document.getElementById('dniInput');
        const resultDiv = document.getElementById('checkinResult');

        // Auto-submit al presionar Enter
        dniInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                checkIn();
            }
        });

        // Auto-focus
        dniInput.focus();

        async function checkIn() {
            const dni = dniInput.value.trim();

            if (dni.length < 7) {
                showResult('error', 'Ingrese un DNI válido (mínimo 7 dígitos).');
                return;
            }

            // Loading state
            showResult('warning', 'Verificando...');
            dniInput.disabled = true;

            try {
                const response = await fetch('/api/checkin.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ dni: dni })
                });

                const data = await response.json();

                if (data.success) {
                    showResult('success', data.message);
                    dniInput.value = '';
                } else {
                    showResult('error', data.message);
                }
            } catch (err) {
                showResult('error', 'Error de conexión. Intente nuevamente.');
            }

            dniInput.disabled = false;
            dniInput.focus();
        }

        function showResult(type, message) {
            resultDiv.className = 'checkin-result ' + type;
            resultDiv.textContent = message;
            resultDiv.style.display = 'block';

            // Auto-ocultar después de 5 segundos
            clearTimeout(window._resultTimeout);
            window._resultTimeout = setTimeout(() => {
                resultDiv.style.display = 'none';
            }, 5000);
        }
    </script>
</body>
</html>
