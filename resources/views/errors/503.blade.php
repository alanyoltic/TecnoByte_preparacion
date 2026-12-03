<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>TecnoByte | Mantenimiento Programado</title>

  <style>
    :root {
      --bg: #05070F;
      --surface: rgba(15, 23, 42, 0.78);
      --surface-soft: rgba(15, 23, 42, 0.55);
      --border: rgba(51, 65, 85, 0.85);
      --border-soft: rgba(255, 255, 255, 0.08);
      --text: #F8FAFC;
      --muted: #94A3B8;
      --muted-strong: #CBD5E1;
      --orange: #FF9521;
      --orange-hover: #E88416;
      --orange-soft: rgba(255, 149, 33, 0.14);
      --orange-border: rgba(255, 149, 33, 0.34);
      --emerald: #34D399;
    }

    * { box-sizing: border-box; }

    html, body {
      margin: 0;
      padding: 0;
      min-height: 100vh;
    }

    body {
      display: grid;
      place-items: center;
      background: var(--bg);
      color: var(--text);
      font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      padding: 24px;
      position: relative;
      overflow-x: hidden;
      -webkit-font-smoothing: antialiased;
    }

    /* Fondo atmosférico sutil */
    .backdrop {
      position: fixed;
      inset: 0;
      pointer-events: none;
      overflow: hidden;
      z-index: 0;
    }

    .orb {
      position: absolute;
      border-radius: 999px;
      filter: blur(85px);
      opacity: 0.45;
    }

    .orb-1 {
      width: 520px;
      height: 520px;
      top: -180px;
      left: -160px;
      background: rgba(37, 99, 235, 0.28);
    }

    .orb-2 {
      width: 480px;
      height: 480px;
      top: 20%;
      right: -180px;
      background: rgba(79, 70, 229, 0.24);
    }

    .orb-3 {
      width: 640px;
      height: 640px;
      bottom: -260px;
      left: 50%;
      transform: translateX(-50%);
      background: rgba(255, 149, 33, 0.18);
    }

    .grid-pattern {
      position: absolute;
      inset: 0;
      opacity: 0.05;
      background-image: radial-gradient(rgba(255, 255, 255, 0.9) 1px, transparent 1px);
      background-size: 22px 22px;
    }

    /* Contenedor principal */
    .container {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 600px;
    }

    /* Marca superior */
    .brand {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      margin-bottom: 22px;
    }

    .brand-mark {
      height: 54px;
      min-width: 54px;
      padding: 8px 16px;
      border-radius: 16px;
      background: rgba(15, 23, 42, 0.82);
      border: 1px solid var(--border);
      box-shadow: 0 18px 42px rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(14px);
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .brand-mark img {
      max-height: 34px;
      max-width: 170px;
      width: auto;
      display: block;
      object-fit: contain;
    }

    .brand-fallback {
      display: none;
      font-weight: 800;
      font-size: 18px;
      letter-spacing: 0.08em;
      color: var(--orange);
    }

    .brand-sub {
      margin: 12px 0 0;
      font-size: 12px;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      color: var(--muted);
      font-weight: 600;
    }

    /* Tarjeta principal */
    .card {
      border-radius: 24px;
      background: var(--surface);
      border: 1px solid var(--border);
      box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65);
      backdrop-filter: blur(20px);
      overflow: hidden;
    }

    .card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 16px 24px;
      border-bottom: 1px solid var(--border-soft);
      background: rgba(2, 6, 23, 0.45);
    }

    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 12px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 600;
      color: var(--orange);
      background: var(--orange-soft);
      border: 1px solid var(--orange-border);
    }

    .status-dot {
      width: 8px;
      height: 8px;
      border-radius: 999px;
      background: var(--orange);
      box-shadow: 0 0 12px rgba(255, 149, 33, 0.85);
      animation: pulse 1.8s ease-in-out infinite;
    }

    @keyframes pulse {
      0%, 100% { transform: scale(1); opacity: 1; }
      50% { transform: scale(0.75); opacity: 0.5; }
    }

    .http-code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 11px;
      font-weight: 600;
      color: var(--muted);
      padding: 4px 10px;
      border-radius: 8px;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid var(--border-soft);
    }

    /* Cuerpo */
    .card-body {
      padding: 32px 28px 28px;
      text-align: center;
    }

    .icon-wrap {
      width: 64px;
      height: 64px;
      margin: 0 auto 20px;
      border-radius: 18px;
      background: var(--orange-soft);
      border: 1px solid var(--orange-border);
      display: grid;
      place-items: center;
      color: var(--orange);
      box-shadow: 0 12px 30px rgba(255, 149, 33, 0.14);
    }

    .icon-wrap svg {
      width: 30px;
      height: 30px;
    }

    h1 {
      margin: 0 0 10px;
      font-size: 24px;
      line-height: 1.25;
      font-weight: 800;
      letter-spacing: -0.01em;
      color: var(--text);
    }

    .lead {
      margin: 0 auto;
      max-width: 460px;
      font-size: 14px;
      line-height: 1.65;
      color: var(--muted-strong);
    }

    /* Barra de progreso indeterminada sutil */
    .progress-track {
      position: relative;
      height: 4px;
      width: 100%;
      max-width: 360px;
      margin: 24px auto 0;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.08);
      overflow: hidden;
    }

    .progress-bar {
      position: absolute;
      inset: 0 auto 0 0;
      width: 38%;
      border-radius: 999px;
      background: linear-gradient(90deg, transparent, var(--orange), #FDBA74);
      animation: slide 2.2s ease-in-out infinite;
    }

    @keyframes slide {
      0% { transform: translateX(-110%); }
      100% { transform: translateX(300%); }
    }

    /* Indicadores de confianza */
    .info-grid {
      margin-top: 24px;
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 10px;
      text-align: left;
    }

    .info-item {
      padding: 12px;
      border-radius: 14px;
      background: var(--surface-soft);
      border: 1px solid var(--border-soft);
    }

    .info-label {
      display: flex;
      align-items: center;
      gap: 6px;
      font-size: 11px;
      font-weight: 700;
      color: var(--text);
      margin-bottom: 3px;
    }

    .info-dot-ok {
      width: 6px;
      height: 6px;
      border-radius: 999px;
      background: var(--emerald);
      flex-shrink: 0;
    }

    .info-dot-warn {
      width: 6px;
      height: 6px;
      border-radius: 999px;
      background: var(--orange);
      flex-shrink: 0;
    }

    .info-desc {
      margin: 0;
      font-size: 11px;
      line-height: 1.4;
      color: var(--muted);
    }

    /* Acciones */
    .actions {
      margin-top: 24px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
    }

    .btn-retry {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 10px 20px;
      border-radius: 12px;
      border: 1px solid var(--orange-border);
      background: var(--orange);
      color: #0F172A;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      transition: background 0.18s ease, transform 0.15s ease;
      box-shadow: 0 10px 24px rgba(255, 149, 33, 0.22);
    }

    .btn-retry:hover {
      background: var(--orange-hover);
      transform: translateY(-1px);
    }

    .btn-retry:active {
      transform: translateY(0);
    }

    .btn-retry svg {
      width: 15px;
      height: 15px;
    }

    .auto-check {
      font-size: 11px;
      color: var(--muted);
    }

    /* Pie */
    .card-footer {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      padding: 14px 24px;
      border-top: 1px solid var(--border-soft);
      background: rgba(2, 6, 23, 0.45);
      font-size: 12px;
      color: var(--muted);
    }

    .below-note {
      margin-top: 14px;
      text-align: center;
      font-size: 12px;
      color: var(--muted);
    }

    @media (max-width: 540px) {
      .card-body { padding: 26px 20px 22px; }
      .card-header, .card-footer { padding: 14px 18px; }
      h1 { font-size: 20px; }
      .info-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <div class="backdrop" aria-hidden="true">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="grid-pattern"></div>
  </div>

  <main class="container">
    <div class="brand">
      <div class="brand-mark">
        <img
          src="{{ asset('images/logo-tecnobyte.png') }}"
          alt="TecnoByte"
          onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';"
        >
        <span class="brand-fallback">TECNOBYTE</span>
      </div>
      <p class="brand-sub">Plataforma Operativa Interna</p>
    </div>

    <section class="card" aria-labelledby="maintenance-title">
      <div class="card-header">
        <div class="status-pill">
          <span class="status-dot" aria-hidden="true"></span>
          Mantenimiento programado
        </div>
        <span class="http-code">HTTP 503</span>
      </div>

      <div class="card-body">
        <div class="icon-wrap" aria-hidden="true">
          <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          </svg>
        </div>

        <h1 id="maintenance-title">Estamos actualizando la plataforma</h1>

        <p class="lead">
          El sistema se encuentra temporalmente fuera de servicio mientras aplicamos mejoras de estabilidad y actualización de módulos. Tu información permanece segura y el acceso se restablecerá en breve.
        </p>

        <div class="progress-track" aria-hidden="true">
          <div class="progress-bar"></div>
        </div>

        <div class="info-grid">
          <div class="info-item">
            <div class="info-label">
              <span class="info-dot-warn"></span>
              Actualización
            </div>
            <p class="info-desc">Despliegue de cambios en curso.</p>
          </div>
          <div class="info-item">
            <div class="info-label">
              <span class="info-dot-ok"></span>
              Datos seguros
            </div>
            <p class="info-desc">Respaldo e integridad protegidos.</p>
          </div>
          <div class="info-item">
            <div class="info-label">
              <span class="info-dot-ok"></span>
              Reconexión
            </div>
            <p class="info-desc">Verificación automática activa.</p>
          </div>
        </div>

        <div class="actions">
          <button type="button" class="btn-retry" id="retryBtn">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Reintentar acceso
          </button>
          <span class="auto-check" id="autoCheckText">
            Se verificará disponibilidad automáticamente cada 60 segundos.
          </span>
        </div>
      </div>

      <div class="card-footer">
        <span>© {{ date('Y') }} TecnoByte</span>
        <span>Departamento de Sistemas</span>
      </div>
    </section>

    <p class="below-note">
      Si requieres asistencia o acceso prioritario, comunícate con el área de Administración o Sistemas.
    </p>
  </main>

  <script>
    (function () {
      const retryBtn = document.getElementById('retryBtn');
      const statusText = document.getElementById('autoCheckText');

      if (retryBtn) {
        retryBtn.addEventListener('click', function () {
          window.location.reload();
        });
      }

      async function verificarDisponibilidad() {
        try {
          const res = await fetch(window.location.href, {
            method: 'HEAD',
            cache: 'no-store'
          });

          if (res.status !== 503 && res.status < 500) {
            if (statusText) {
              statusText.textContent = 'Servicio restablecido. Redirigiendo…';
            }
            window.location.reload();
          }
        } catch (e) {
          // El servidor sigue en mantenimiento o reiniciando; reintentar en el siguiente ciclo.
        }
      }

      setInterval(verificarDisponibilidad, 60000);
    })();
  </script>
</body>
</html>
