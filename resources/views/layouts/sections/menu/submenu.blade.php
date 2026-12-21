<ul class="menu-sub">
    @if (isset($menu))
        @foreach ($menu as $submenu)
            {{-- active menu method --}}
            @php
                $activeClass = null;
                $active = $configData['layout'] === 'vertical' ? 'active open' : 'active';
                $currentRouteName = Route::currentRouteName();

                if ($currentRouteName === $submenu->slug) {
                    $activeClass = 'active';
                } elseif (isset($submenu->submenu)) {
                    if (gettype($submenu->slug) === 'array') {
                        foreach ($submenu->slug as $slug) {
                            if (str_contains($currentRouteName, $slug) and strpos($currentRouteName, $slug) === 0) {
                                $activeClass = $active;
                            }
                        }
                    } else {
                        if (
                            str_contains($currentRouteName, $submenu->slug) and
                            strpos($currentRouteName, $submenu->slug) === 0
                        ) {
                            $activeClass = $active;
                        }
                    }
                }
            @endphp

            <li class="menu-item {{ $activeClass }}">
                @php
                    $submenuLabel = '';
                    $submenuLabelText = '';
                    if (isset($submenu->name)) {
                        if (is_array($submenu->name)) {
                            $submenuLabel = $submenu->name[app()->getLocale()] ?? reset($submenu->name) ?? '';
                        } else {
                            $submenuLabel = $submenu->name;
                        }
                    }

                    if (is_scalar($submenuLabel)) {
                        $translatedSubmenuLabel = __((string) $submenuLabel);
                        $submenuLabelText = is_scalar($translatedSubmenuLabel) ? (string) $translatedSubmenuLabel : (string) $submenuLabel;
                    }

                    $badgeColor = '';
                    $badgeText = '';
                    if (isset($submenu->badge)) {
                        $badgeColorRaw = is_array($submenu->badge) ? ($submenu->badge[0] ?? '') : '';
                        $badgeTextRaw = is_array($submenu->badge) ? ($submenu->badge[1] ?? '') : '';

                        $badgeColor = is_scalar($badgeColorRaw) ? (string) $badgeColorRaw : '';
                        $badgeText = is_scalar($badgeTextRaw) ? (string) $badgeTextRaw : '';
                    }
                @endphp
                <a href="{{ isset($submenu->url) ? url($submenu->url) : 'javascript:void(0)' }}"
                    class="{{ isset($submenu->submenu) ? 'menu-link menu-toggle' : 'menu-link' }}"
                    @if (isset($submenu->target) and !empty($submenu->target)) target="_blank" @endif>
                    @if (isset($submenu->icon))
                        <i class="{{ $submenu->icon }}"></i>
                    @endif
                    <div>{{ $submenuLabelText }}</div>
                    @if (!empty($badgeColor) || !empty($badgeText))
                        <div class="badge bg-{{ $badgeColor }} rounded-pill ms-auto">{{ $badgeText }}</div>
                    @endif
                </a>

                {{-- submenu --}}
                @if (isset($submenu->submenu))
                    @include('layouts.sections.menu.submenu', ['menu' => $submenu->submenu])
                @endif
            </li>
        @endforeach
    @endif
</ul>
