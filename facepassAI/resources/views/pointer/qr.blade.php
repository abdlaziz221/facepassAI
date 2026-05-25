<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pointage QR — FacePass AI</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #050609; color: #e5e7eb; font-family: 'Figtree', system-ui, sans-serif;
               min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07);
                border-radius: 24px; padding: 40px 32px; width: 100%; max-width: 440px; text-align: center; }
        h1 { font-size: 26px; font-weight: 800; color: white; margin-bottom: 6px; }
        p { color: #94a3b8; font-size: 14px; margin-bottom: 28px; }
        .input { background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.1);
                 color: white; width: 100%; padding: 14px; border-radius: 10px;
                 font-size: 16px; text-align: center; letter-spacing: 0.08em; outline: none; }
        .input:focus { border-color: rgba(99,102,241,0.6); box-shadow: 0 0 0 4px rgba(99,102,241,0.14); }
        .btn { display: block; width: 100%; padding: 14px; margin-top: 16px;
               background: linear-gradient(135deg, #6366f1, #8b5cf6);
               color: white; border: none; border-radius: 10px; font-size: 16px;
               font-weight: 700; cursor: pointer; }
        .btn:hover { opacity: .9; }
        .result { margin-top: 20px; padding: 14px 18px; border-radius: 12px; font-size: 14px;
                  font-weight: 600; display: none; }
        .result.ok  { background: rgba(16,185,129,0.12); border: 1px solid rgba(16,185,129,0.3); color: #6ee7b7; }
        .result.err { background: rgba(239,68,68,0.12);  border: 1px solid rgba(239,68,68,0.3);  color: #fca5a5; }
        .or { color: #6b7280; font-size: 12px; margin: 16px 0; }
        .back { color: #818cf8; font-size: 13px; text-decoration: none; display: block; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="card">
        {{-- Logo --}}
        <div style="margin-bottom: 24px;">
            <span style="font-size: 40px;">📱</span>
        </div>

        <h1>Pointage QR Code</h1>
        <p>Scannez votre QR code personnel ou collez le token ci-dessous.</p>

        {{-- Token manuel --}}
        <input type="text" id="token-input" class="input"
               placeholder="Token QR (UUID)" autocomplete="off"
               value="{{ request('token') }}">
        <button class="btn" onclick="pointer()">Pointer</button>

        <div class="result" id="result"></div>

        <div class="or">— ou —</div>
        <p style="margin-bottom: 0;">Pointez via la caméra biométrique :</p>
        <a href="{{ route('pointages.create') }}" class="back">← Retour au kiosque caméra</a>
    </div>

    <script>
    // Auto-submit si token présent dans l'URL
    document.addEventListener('DOMContentLoaded', function() {
        const t = document.getElementById('token-input').value.trim();
        if (t.length === 36) pointer(); // UUID = 36 chars
    });

    async function pointer() {
        const token = document.getElementById('token-input').value.trim();
        const resEl = document.getElementById('result');
        if (!token) { showResult('error', 'Entrez un token QR.'); return; }

        try {
            const r = await fetch('{{ route("pointages.qr.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ token })
            });
            const data = await r.json();
            if (r.ok && data.ok) {
                showResult('ok', '✓ ' + data.message + ' · ' + data.heure);
                document.getElementById('token-input').value = '';
            } else {
                showResult('error', '✕ ' + (data.error || 'Erreur inconnue.'));
            }
        } catch (e) {
            showResult('error', '✕ Erreur réseau. Vérifiez la connexion.');
        }
    }

    function showResult(type, msg) {
        const el = document.getElementById('result');
        el.className = 'result ' + (type === 'ok' ? 'ok' : 'err');
        el.textContent = msg;
        el.style.display = 'block';
        setTimeout(() => el.style.display = 'none', 5000);
    }
    </script>
</body>
</html>
