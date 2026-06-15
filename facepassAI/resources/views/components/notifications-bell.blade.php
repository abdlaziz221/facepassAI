@auth
@php
    // 1 seule requête DB au lieu de 2 : on charge les 5 dernières notifs
    // puis on compte les non-lues depuis la même collection.
    $initNotifsRaw = auth()->user()->notifications()->limit(5)->get();
    $unreadCount   = (int) $initNotifsRaw->whereNull('read_at')->count();
    $initNotifs    = $initNotifsRaw->map(fn ($n) => [
        'id'      => $n->id,
        'message' => $n->data['message'] ?? 'Notification',
        'read_at' => $n->read_at ? $n->read_at->toISOString() : null,
        'created' => $n->created_at->diffForHumans(),
    ])->values()->all();
@endphp

<div x-data='notifBell(@json($unreadCount), @json($initNotifs))' style="position: relative;">

    {{-- Bouton cloche --}}
    <button type="button" @click="toggle()" :style="open ? 'color:#a5b4fc' : ''"
            style="position: relative; padding: 8px; background: transparent; border: none; cursor: pointer; color: #cbd5e1; transition: color .15s;">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0m6 0H9"/>
        </svg>
        <span x-show="unread > 0" x-cloak
              x-text="unread > 9 ? '9+' : unread"
              style="position: absolute; top: 2px; right: 2px; min-width: 18px; height: 18px;
                     background: #ef4444; color: white; font-size: 10px; font-weight: 700;
                     border-radius: 9px; display: inline-flex; align-items: center;
                     justify-content: center; padding: 0 5px;"></span>
    </button>

    {{-- Dropdown --}}
    <div x-show="open" x-cloak @click.outside="open = false"
         style="position: absolute; right: 0; top: 100%; margin-top: 8px; width: 360px;
                background: #0f172a; border: 1px solid rgba(255,255,255,0.08);
                border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.4);
                z-index: 50; max-height: 480px; overflow-y: auto;">

        <div style="padding: 14px 16px; border-bottom: 1px solid rgba(255,255,255,0.06);
                    display: flex; justify-content: space-between; align-items: center;
                    position: sticky; top: 0; background: #0f172a;">
            <span style="font-weight: 600; color: white; font-size: 14px;">
                Notifications
                <span x-show="unread > 0" x-cloak
                      x-text="unread + ' non lue(s)'"
                      style="margin-left: 6px; background: rgba(239,68,68,0.2); color: #fca5a5;
                             font-size: 11px; padding: 2px 7px; border-radius: 999px;"></span>
            </span>
            <button type="button" x-show="unread > 0" x-cloak @click="markAllRead()"
                    style="background: none; border: none; color: #67e8f9; font-size: 12px; cursor: pointer;">
                Tout marquer comme lu
            </button>
        </div>

        <template x-if="notifications.length === 0">
            <p style="padding: 24px 16px; text-align: center; color: #6b7280; font-size: 13px;">
                Aucune notification.
            </p>
        </template>

        <template x-for="n in notifications" :key="n.id">
            <div @click="markOneRead(n)"
                 style="padding: 12px 16px; border-bottom: 1px solid rgba(255,255,255,0.05);
                        cursor: pointer; transition: background .15s;"
                 :style="n.read_at ? 'opacity:.55' : 'background:rgba(99,102,241,0.05)'"
                 @mouseenter="$el.style.background = n.read_at ? '' : 'rgba(99,102,241,0.10)'"
                 @mouseleave="$el.style.background = n.read_at ? '' : 'rgba(99,102,241,0.05)'">
                <div style="display: flex; align-items: flex-start; gap: 8px;">
                    <span x-show="!n.read_at" x-cloak
                          style="margin-top:5px; width:6px; height:6px; border-radius:999px;
                                 background:#818cf8; flex-shrink:0;"></span>
                    <div>
                        <p style="margin:0; color:white; font-size:13px; line-height:1.4;" x-text="n.message"></p>
                        <p style="margin:4px 0 0; color:#6b7280; font-size:11px;" x-text="n.created"></p>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
document.addEventListener('alpine:init', function () {
    Alpine.data('notifBell', function (initUnread, initNotifs) {
        return {
            open: false,
            unread: initUnread,
            notifications: initNotifs,
            csrf: document.querySelector('meta[name=csrf-token]') ? document.querySelector('meta[name=csrf-token]').content : '',
            _pollTimer: null,

            _sse: null,

            init() {
                this._connectSse();
            },
            destroy() {
                if (this._sse) { this._sse.close(); this._sse = null; }
            },

            _connectSse() {
                if (!navigator.onLine || !window.EventSource) {
                    // Fallback polling si SSE non dispo
                    this._pollTimer = setInterval(() => this.refresh(), 30000);
                    return;
                }
                const self = this;
                const es = new EventSource('{{ route('notifications.stream') }}');
                this._sse = es;

                es.addEventListener('notifications', function (e) {
                    try {
                        const data = JSON.parse(e.data);
                        self.unread = data.unread_count;
                        self.notifications = data.latest.map(n => ({
                            id: n.id,
                            message: n.data ? (n.data.message || 'Notification') : 'Notification',
                            read_at: n.read_at,
                            created: n.created,
                        }));
                    } catch (_) {}
                });

                // Après 30 s, le serveur envoie 'close' → on se reconnecte 5 s après
                es.addEventListener('close', function () {
                    es.close();
                    self._sse = null;
                    setTimeout(() => self._connectSse(), 5000);
                });

                es.onerror = function () {
                    es.close();
                    self._sse = null;
                    // Reconnexion après 15 s en cas d'erreur réseau
                    setTimeout(() => self._connectSse(), 15000);
                };
            },

            toggle() {
                this.open = !this.open;
                if (this.open) this.refresh();
            },

            async refresh() {
                if (!navigator.onLine) return;
                try {
                    const r = await fetch('{{ route('notifications.summary') }}', {
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf }
                    });
                    if (!r.ok) return;
                    const data = await r.json();
                    this.unread = data.unread_count;
                    this.notifications = data.latest.map(n => ({
                        id: n.id,
                        message: n.data ? (n.data.message || 'Notification') : 'Notification',
                        read_at: n.read_at,
                        created: n.created,
                    }));
                } catch (_) {}
            },

            async markAllRead() {
                if (!navigator.onLine) { return; }
                try {
                    await fetch('{{ route('notifications.markAllRead') }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' }
                    });
                    this.unread = 0;
                    this.notifications = this.notifications.map(n => Object.assign({}, n, { read_at: new Date().toISOString() }));
                } catch (_) {}
            },

            markOneRead(n) {
                if (n.read_at || !navigator.onLine) return;
                fetch('/notifications/' + n.id + '/read', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' }
                }).catch(function(){});
                n.read_at = new Date().toISOString();
                this.unread = Math.max(0, this.unread - 1);
            },
        };
    });
});
</script>
@endauth
