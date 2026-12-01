<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sales Submission System')</title>
    @vite(['resources/css/app.css'])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        main {
            flex: 1;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-2">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <img src="{{ asset('img/karisma_logo.png') }}" alt="Logo" class="h-20 w-24 object-contain">
                        <span class="ml-2 text-xl font-bold text-gray-900">Karisma Difon</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-700">
                        <span class="font-semibold">{{ Auth::user()->name }}</span>
                        <span class="text-gray-500 ml-2">({{ Auth::user()->role_label }})</span>
                    </span>

                    @if(Auth::user()->isApprover())
                        <button type="button"
                            id="browserNotificationToggle"
                            class="hidden items-center gap-2 px-3 py-2 text-sm font-medium text-indigo-700 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            title="Aktifkan notifikasi browser">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0m6 0H9"/>
                            </svg>
                            Notifikasi
                        </button>
                    @endif
                    
                    <!-- Dropdown Menu -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" @click.away="open = false" 
                            class="flex items-center space-x-2 px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>Akun</span>
                            <svg class="w-4 h-4" :class="{'rotate-180': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <!-- Dropdown Content -->
                        <div x-show="open" 
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-56 bg-white rounded-lg shadow-xl border border-gray-200 z-50">
                            
                            <!-- Profile Info -->
                            <div class="px-4 py-3 border-b border-gray-100">
                                <p class="text-sm font-semibold text-gray-900">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-gray-600 mt-1">{{ Auth::user()->email }}</p>
                            </div>

                            <!-- Menu Items -->
                            <div class="py-2">
                                @if(in_array(Auth::user()->role, ['direktur', 'approver5', 'approver6']))
                                <a href="{{ route('direktur.index') }}" 
                                    class="flex items-center px-4 py-2 text-sm text-indigo-700 hover:bg-indigo-50 font-medium transition">
                                    <svg class="w-5 h-5 mr-3 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                    </svg>
                                    Dashboard Pengajuan
                                </a>
                                @endif

                                <a href="{{ route('profile.edit', ['redirect_to' => url()->current()]) }}" 
                                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition">
                                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    Pengaturan Akun
                                </a>
                                
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" 
                                        class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
                                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                        </svg>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Flash Messages -->
    @if(session('error'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-lg shadow">
            <div class="flex">
                <svg class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <p class="ml-3 text-sm font-medium text-red-800">{{ session('error') }}</p>
            </div>
        </div>
    </div>
    @endif

    <main class="flex-1 px-6 sm:px-8 lg:px-20 py-8">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="md:flex md:items-center md:justify-between">
                <!-- Left Side - Company Info -->
                <div class="flex items-center space-x-3 mb-4 md:mb-0">
                    <img src="{{ asset('img/karisma_logo.png') }}" alt="Logo" class="h-10 w-12 object-contain">
                    <div>
                        <p class="text-sm font-semibold text-gray-900">PT Karisma Indoargo Universal</p>
                        <p class="text-xs text-gray-500">Difon System</p>
                    </div>
                </div>

                <!-- Center - Links (Optional) -->
                <div class="flex space-x-6 mb-4 md:mb-0">
                    <a href="#" class="text-sm text-gray-600 hover:text-indigo-600 transition">
                        Bantuan
                    </a>
                    <a href="#" class="text-sm text-gray-600 hover:text-indigo-600 transition">
                        Panduan
                    </a>
                    <a href="#" class="text-sm text-gray-600 hover:text-indigo-600 transition">
                        Kontak
                    </a>
                </div>

                <!-- Right Side - Copyright -->
                <div class="text-center md:text-right">
                    <p class="text-xs text-gray-500">
                        &copy; {{ date('Y') }} Karisma Difon. All rights reserved.
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                        Version 1.0.0
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Alpine.js for Dropdown -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @if(Auth::user()->isApprover())
    <script>
        (function () {
            const button = document.getElementById('browserNotificationToggle');
            const endpoint = @json(route('approvals.notifications.pending'));
            const storageKey = 'approval-browser-notifications:{{ Auth::id() }}:{{ Auth::user()->role }}';
            const pollInterval = 5000;
            let pollTimer = null;

            if (!button || !('Notification' in window)) {
                return;
            }

            function readNotifiedKeys() {
                try {
                    return new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'));
                } catch (error) {
                    return new Set();
                }
            }

            function saveNotifiedKeys(keys) {
                const latestKeys = Array.from(keys).slice(-100);
                localStorage.setItem(storageKey, JSON.stringify(latestKeys));
            }

            function updateButton() {
                if (Notification.permission === 'granted') {
                    button.classList.add('hidden');
                    button.classList.remove('inline-flex');
                    return;
                }

                button.classList.remove('hidden');
                button.classList.add('inline-flex');
                button.disabled = Notification.permission === 'denied';
                button.title = Notification.permission === 'denied'
                    ? 'Izin notifikasi diblokir di pengaturan browser'
                    : 'Aktifkan notifikasi browser';
            }

            function showNotification(item) {
                const notification = new Notification(item.title, {
                    body: item.body,
                    tag: item.key,
                    renotify: false,
                    requireInteraction: true,
                });

                notification.onclick = function () {
                    window.focus();
                    window.location.href = item.url;
                    notification.close();
                };
            }

            async function checkPendingApprovals() {
                if (Notification.permission !== 'granted') {
                    updateButton();
                    return;
                }

                // Jangan polling background jika user sedang idle (> 2 menit) agar tidak memperpanjang sesi secara otomatis
                if (window.isAppUserActive && !window.isAppUserActive()) {
                    return;
                }

                try {
                    const response = await fetch(endpoint, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        return;
                    }

                    const data = await response.json();
                    const notifiedKeys = readNotifiedKeys();
                    const newItems = (data.items || []).filter(function (item) {
                        return item.key && !notifiedKeys.has(item.key);
                    });

                    newItems.forEach(function (item) {
                        notifiedKeys.add(item.key);
                        saveNotifiedKeys(notifiedKeys);
                        showNotification(item);
                    });
                } catch (error) {
                    // Browser notification is optional; approval flow should never be blocked by it.
                }
            }

            function startPolling() {
                if (pollTimer) {
                    return;
                }

                checkPendingApprovals();
                pollTimer = window.setInterval(checkPendingApprovals, pollInterval);
            }

            button.addEventListener('click', async function () {
                if (Notification.permission === 'default') {
                    await Notification.requestPermission();
                }

                updateButton();

                if (Notification.permission === 'granted') {
                    startPolling();
                }
            });

            updateButton();

            if (Notification.permission === 'granted') {
                startPolling();
            }

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden && Notification.permission === 'granted') {
                    checkPendingApprovals();
                }
            });

            window.addEventListener('focus', function () {
                if (Notification.permission === 'granted') {
                    checkPendingApprovals();
                }
            });
        })();
    </script>
    @endif

    @if(Auth::user()?->role !== 'approver2')
    <!-- Session Timeout Warning Modal (15 Menit) -->
    <div id="sessionTimeoutModal" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/60 backdrop-blur-sm hidden" role="dialog" aria-modal="true">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-6 border border-gray-100 transform transition-all">
            <div class="flex items-center space-x-3 mb-4">
                <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Sesi Segera Berakhir</h3>
                    <p class="text-xs text-gray-500">Batas waktu sesi login 15 menit</p>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-6 leading-relaxed">
                Anda tidak melakukan aktivitas selama hampir 15 menit. Sesi login akan otomatis berakhir dalam <span id="sessionCountdownText" class="font-bold text-amber-600 text-base">60</span> detik.
            </p>
            <div class="flex items-center justify-end space-x-3">
                <button type="button" id="sessionLogoutBtn" class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                    Logout Sekarang
                </button>
                <button type="button" id="sessionKeepAliveBtn" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                    Tetap Login
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Session Timeout Manager -->
    <script>
        (function () {
            const DISABLE_SESSION_TIMEOUT = @json(Auth::user()?->role === 'approver2');
            const SESSION_TIMEOUT_MS = 15 * 60 * 1000; // 15 menit
            const WARNING_TIME_MS = 60 * 1000;         // 60 detik sebelum berakhir
            const PING_INTERVAL_MS = 4 * 60 * 1000;    // Ping server jika aktif > 4 menit agar sesi tetap valid
            const pingUrl = @json(route('session.ping'));
            const logoutUrl = @json(route('logout'));
            const loginUrl = @json(route('login')) + '?session_expired=1';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                           || '{{ csrf_token() }}';

            let lastActivityTime = Date.now();
            let lastPingTime = Date.now();
            let warningModalOpen = false;
            let checkIntervalTimer = null;
            let isLoggingOut = false;

            const modal = document.getElementById('sessionTimeoutModal');
            const countdownEl = document.getElementById('sessionCountdownText');
            const keepAliveBtn = document.getElementById('sessionKeepAliveBtn');
            const logoutBtn = document.getElementById('sessionLogoutBtn');

            function resetActivity() {
                if (isLoggingOut) return;
                const now = Date.now();
                lastActivityTime = now;

                if (warningModalOpen) {
                    hideWarning();
                    pingServer();
                    return;
                }

                // Jika user sedang aktif dan sudah > 4 menit sejak ping terakhir, segarkan sesi di server
                if (now - lastPingTime > PING_INTERVAL_MS) {
                    pingServer();
                }
            }

            function showWarning(remainingSeconds) {
                if (!warningModalOpen) {
                    warningModalOpen = true;
                    if (modal) modal.classList.remove('hidden');
                }
                if (countdownEl) {
                    countdownEl.textContent = Math.max(0, remainingSeconds);
                }
            }

            function hideWarning() {
                warningModalOpen = false;
                if (modal) modal.classList.add('hidden');
            }

            async function pingServer() {
                lastPingTime = Date.now();
                try {
                    await fetch(pingUrl, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin'
                    });
                } catch (e) {
                    // ignore
                }
            }

            function performLogout() {
                if (isLoggingOut) return;
                isLoggingOut = true;

                try {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = logoutUrl;

                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = csrfToken;
                    form.appendChild(csrfInput);

                    const expiredInput = document.createElement('input');
                    expiredInput.type = 'hidden';
                    expiredInput.name = 'session_expired';
                    expiredInput.value = '1';
                    form.appendChild(expiredInput);

                    document.body.appendChild(form);
                    form.submit();
                } catch (err) {
                    window.location.href = loginUrl;
                }
            }

            function checkSession() {
                if (isLoggingOut) return;
                const idleMs = Date.now() - lastActivityTime;
                const remainingMs = SESSION_TIMEOUT_MS - idleMs;

                if (remainingMs <= 0) {
                    clearInterval(checkIntervalTimer);
                    performLogout();
                    return;
                }

                if (remainingMs <= WARNING_TIME_MS) {
                    showWarning(Math.ceil(remainingMs / 1000));
                } else if (warningModalOpen) {
                    hideWarning();
                }
            }

            // Tangkap interaksi pengguna
            ['mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (evt) {
                window.addEventListener(evt, resetActivity, { passive: true });
            });

            if (keepAliveBtn) {
                keepAliveBtn.addEventListener('click', function () {
                    lastActivityTime = Date.now();
                    hideWarning();
                    pingServer();
                });
            }

            if (logoutBtn) {
                logoutBtn.addEventListener('click', function () {
                    performLogout();
                });
            }

            // Expose fungsi ke window untuk memeriksa keaktifan (digunakan oleh polling notifikasi)
            window.isAppUserActive = function () {
                return (Date.now() - lastActivityTime) < (2 * 60 * 1000); // Dianggap aktif jika ada aktivitas dalam 2 menit terakhir
            };

            if (DISABLE_SESSION_TIMEOUT) {
                // Khusus approver level 2: tetap jaga sesi server tetap aktif tanpa batas waktu 15 menit
                setInterval(pingServer, PING_INTERVAL_MS);
            } else {
                checkIntervalTimer = setInterval(checkSession, 1000);
            }
        })();
    </script>
</body>
</html>
