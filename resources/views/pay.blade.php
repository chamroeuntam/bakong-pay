<!DOCTYPE html>
<html>
<head>
    <title>Payment QR</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Kantumruy Pro', sans-serif;
            text-align: center;
            margin-top: 50px;
        }
        h2 {
            margin-bottom: 20px;
        }
        img {
            border: 1px solid #000;
            padding: 10px;
            background: #fff;
            border-radius: 12px;
            box-shadow: #000 4px 4px 10px;
        }
        p {
            font-size: 22px;
        }
        #status {
            font-weight: bold;
            color: #007bff;
            text-transform: uppercase;
            background: #ffc904;
            padding: 4px 12px;
            border-radius: 15px;
            box-shadow: #000 2px 2px 5px;
        }
    </style>
</head>
<body>
    <h2>Scan to Pay (testing)</h2>

    @if($payment->status === 'expired')
        <p style="color:red;">Payment expired</p>
        <p><a href="/pay">Generate QR again</a></p>
    @else
        <img src="data:image/png;base64,{{ $payment->qr_image }}" width="250">
        <p>បីសាច - Store</p>
        <p>Amount: {{ $payment->amount }} KHR</p>
        <p>Status: <span id="status">{{ $payment->status }}</span></p>
        <p>Expires in: <span id="countdown"></span></p>
        @if(app()->environment('local') || true)
            
            {{-- <p><button id="simulatePay">Simulate Payment</button></p> --}}
        @endif
    @endif

    <script>
    const invoice = "{{ $payment->invoice_id }}";
    // expiry timestamp in milliseconds (use Carbon::parse in case attribute is a string)
    const expiresAtMs = {{ $payment->expires_at ? (\Carbon\Carbon::parse($payment->expires_at)->getTimestamp() * 1000) : 'null' }};
        const checkUrl = '/pay-check/' + invoice; // matches routes/web.php
        const pollIntervalMs = 3000; // 3 seconds

        function checkStatus() {
            fetch(checkUrl, { cache: 'no-store' })
                .then(res => {
                    if (!res.ok) throw new Error('Network response was not ok');
                    return res.json();
                })
                .then(data => {
                    const el = document.getElementById('status');
                    if (el) el.innerText = data.status;

                                if (data.status === 'pending') {
                                    setTimeout(checkStatus, pollIntervalMs);
                                } else if (data.status === 'paid') {
                                    // Redirect to success page
                                    window.location.href = '/pay/' + invoice + '/success';
                                } else {
                                    // expired or other terminal state — reload to reflect latest server state
                                    window.location.reload();
                                }
                })
                .catch(err => {
                    // network or server error — try again later
                    console.error('Status check failed:', err);
                    setTimeout(checkStatus, pollIntervalMs * 2);
                });
        }

        @if($payment->status === 'pending')
            // start polling shortly after page load
            setTimeout(checkStatus, pollIntervalMs);
            // start countdown updater
            if (expiresAtMs) {
                startCountdown(expiresAtMs);
            }
        @endif
        
        // Countdown timer
        function formatDuration(ms) {
            if (ms <= 0) return '00:00';
            const totalSeconds = Math.floor(ms / 1000);
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;
            if (hours > 0) {
                return `${String(hours).padStart(2,'0')}:${String(minutes).padStart(2,'0')}:${String(seconds).padStart(2,'0')}`;
            }
            return `${String(minutes).padStart(2,'0')}:${String(seconds).padStart(2,'0')}`;
        }

        let countdownTimerId = null;
        function startCountdown(expiryMs) {
            function update() {
                const now = Date.now();
                const diff = expiryMs - now;
                const el = document.getElementById('countdown');
                if (diff <= 0) {
                    if (el) el.innerText = 'Expired';
                    // mark expired locally and reload to reflect server state
                    clearInterval(countdownTimerId);
                    // give a short delay so user sees Expired text before reload
                    setTimeout(() => window.location.reload(), 800);
                    return;
                }
                if (el) el.innerText = formatDuration(diff);
            }
            update();
            countdownTimerId = setInterval(update, 1000);
        }

        // Simulate payment button (POST with CSRF token)
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('simulatePay');
            if (!btn) return;
            btn.addEventListener('click', function () {
                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                fetch('/pay/' + invoice + '/simulate-pay', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({})
                }).then(res => res.json())
                .then(json => {
                    if (json.status === 'paid') {
                        window.location.href = '/pay/' + invoice + '/success';
                        return;
                    }
                    window.location.reload();
                }).catch(err => {
                    console.error('Simulate failed', err);
                });
            });
        });
    </script>
</body>
</html>
