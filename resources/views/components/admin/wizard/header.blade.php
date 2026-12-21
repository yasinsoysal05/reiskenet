@props(['steps' => []])

@php
    $iconAssets = [
        'wizardAccount' => ['file' => 'form-wizard-account.svg', 'id' => 'wizardAccount'],
        'wizardPersonal' => ['file' => 'form-wizard-personal.svg', 'id' => 'wizardPersonal'],
        'wizardAddress' => ['file' => 'form-wizard-address.svg', 'id' => 'wizardAddress'],
        'wizardSocialLink' => ['file' => 'form-wizard-social-link.svg', 'id' => 'wizardSocialLink'],
        'wizardSubmit' => ['file' => 'form-wizard-submit.svg', 'id' => 'wizardSubmit'],
    ];
@endphp

<div class="bs-stepper-header">
    @foreach ($steps as $index => $step)
        @php
            $iconKey = $step['icon'] ?? 'wizardAccount';
            $icon = $iconAssets[$iconKey] ?? $iconAssets['wizardAccount'];
        @endphp
        @if ($index > 0)
            <div class="line">
                <i class="ti ti-chevron-right"></i>
            </div>
        @endif
        <div class="step" data-target="#{{ $step['target'] }}">
            <a type="a" class="step-trigger">
                <span class="bs-stepper-icon">
                    <svg viewBox="0 0 54 54">
                        <use xlink:href="{{ asset('assets/svg/icons/' . $icon['file'] . '#' . $icon['id']) }}"></use>
                    </svg>
                </span>
                <span class="bs-stepper-label">{{ $step['label'] }}</span>
            </a>
        </div>
    @endforeach
</div>
