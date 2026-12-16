@php
    $user = filament()->auth()->user();
@endphp

<x-filament-widgets::widget class="fi-account-widget">
    <x-filament::section>
        <style>
            .caw-user-name {
                color: #0f172a;
            }
            html.dark .caw-user-name,
            .dark .caw-user-name {
                color: #ffffff !important;
            }

            .caw-greeting {
                color: #2563eb;
            }
            html.dark .caw-greeting,
            .dark .caw-greeting {
                color: #60a5fa !important;
            }

            .caw-subtext {
                color: #64748b;
            }
            html.dark .caw-subtext,
            .dark .caw-subtext {
                color: #94a3b8 !important;
            }

            .caw-dot {
                border-color: #ffffff;
            }
            html.dark .caw-dot,
            .dark .caw-dot {
                border-color: #18181b !important;
            }

            .caw-time-pill {
                background: rgba(100, 116, 139, 0.06);
                border: 1px solid rgba(100, 116, 139, 0.18);
            }
            html.dark .caw-time-pill,
            .dark .caw-time-pill {
                background: rgba(255, 255, 255, 0.05) !important;
                border-color: rgba(255, 255, 255, 0.12) !important;
            }

            .caw-time-val {
                color: #0f172a;
            }
            html.dark .caw-time-val,
            .dark .caw-time-val {
                color: #ffffff !important;
            }
        </style>

        <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; flex-wrap: wrap; gap: 16px;">
            {{-- Left Side: Avatar & User Information --}}
            <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
                <div style="position: relative; flex-shrink: 0; width: 56px; height: 56px;">
                    <img
                        src="{{ filament()->getUserAvatarUrl($user) }}"
                        alt="{{ filament()->getUserName($user) }}"
                        width="56"
                        height="56"
                        style="width: 56px; height: 56px; min-width: 56px; min-height: 56px; border-radius: 9999px; object-fit: cover; border: 2px solid rgba(59, 130, 246, 0.25); box-shadow: 0 1px 3px rgba(0,0,0,0.1);"
                        loading="lazy"
                    />
                    <span class="caw-dot" style="position: absolute; bottom: 0px; right: 0px; width: 14px; height: 14px; border-radius: 9999px; background: #22c55e; border-width: 2.5px; border-style: solid;"></span>
                </div>

                <div style="min-width: 0;">
                    <div>
                        <span class="caw-greeting" style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">
                            {{ $greeting }}
                        </span>
                    </div>

                    <h2 class="caw-user-name text-gray-950 dark:text-white" style="font-size: 20px; font-weight: 700; margin-top: 3px; line-height: 1.25;">
                        {{ filament()->getUserName($user) }}
                    </h2>

                    @if ($user->email ?? null)
                        <div style="margin-top: 6px;">
                            <span class="caw-subtext" style="font-size: 12px; display: inline-flex; align-items: center; gap: 5px;">
                                <x-filament::icon icon="heroicon-m-envelope" class="caw-subtext" style="width: 14px; height: 14px; flex-shrink: 0;" />
                                {{ $user->email }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right Side: Real-Time Operational Telemetry & Logout --}}
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                {{-- Date & Time Pill --}}
                <div class="caw-time-pill" style="display: flex; align-items: center; gap: 10px; border-radius: 12px; padding: 7px 14px;">
                    <x-filament::icon icon="heroicon-m-clock" class="caw-subtext" style="width: 16px; height: 16px; flex-shrink: 0;" />
                    <div style="text-align: left;">
                        <div class="caw-time-val text-gray-950 dark:text-white" style="font-size: 13px; font-weight: 700; line-height: 1.2;">{{ $currentTime }}</div>
                        <div class="caw-subtext" style="font-size: 10px; line-height: 1.2;">{{ $formattedDate }}</div>
                    </div>
                </div>

                {{-- Sign Out Button --}}
                <form action="{{ filament()->getLogoutUrl() }}" method="post" class="fi-account-widget-logout-form">
                    @csrf
                    <x-filament::button
                        color="gray"
                        icon="heroicon-m-arrow-left-on-rectangle"
                        size="md"
                        tag="button"
                        type="submit"
                        tooltip="Keluar dari akun"
                    >
                        Keluar
                    </x-filament::button>
                </form>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
