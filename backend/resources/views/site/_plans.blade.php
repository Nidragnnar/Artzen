{{-- Planos vindos da configuração: preço e lista mudam junto com config/plans.php --}}
<div class="plans">
    @foreach ($plans as $plan)
        <article class="card plan {{ $plan['code'] === 'pro' ? 'plan--featured' : '' }}" data-plan="{{ $plan['code'] }}">
            <div class="plan__head">
                <h3>{{ $plan['name'] }}</h3>
                @unless ($plan['available'])
                    <span class="tag">{{ __('Em breve') }}</span>
                @endunless
            </div>
            <p class="price">
                @if ($plan['price']['amount'] === 0)
                    {{ __('Grátis') }}
                @else
                    US$ {{ rtrim(rtrim(number_format($plan['price']['amount'] / 100, 2, ',', ''), '0'), ',') }}<span class="muted">/{{ __('mês') }}</span>
                @endif
            </p>
            <ul>
                @foreach ($plan['highlights'] as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </article>
    @endforeach
</div>
@if ($trialDays > 0)
    <p class="muted plans-note">{{ __('Comece no Free e teste o Pro grátis por :days dias, sem cartão. Ao voltar para o Free nada é apagado.', ['days' => $trialDays]) }}</p>
@endif
