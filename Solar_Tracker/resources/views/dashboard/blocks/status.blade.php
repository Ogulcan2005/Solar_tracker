<section class="mb-6 rounded-2xl border-2 border-[var(--esg-petrol)] bg-white p-5 shadow-sm">
    <h2 class="flex items-center gap-2 text-lg font-bold text-[var(--esg-petrol)]">
        <span aria-hidden="true">🟢</span> 1. Systeemstatus
    </h2>
    <p class="mt-1 text-sm text-[var(--esg-teal)]">In welke modus staat de tracker op dit moment?</p>

    @if (session('success'))
        <div class="mt-4 rounded-lg bg-green-100 p-3 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mt-4 rounded-lg bg-red-100 p-3 text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @php
        $modeButtons = [
            'automatic' => ['label' => 'Actief', 'style' => 'actief'],
            'manual' => ['label' => 'Handmatig', 'style' => 'handmatig'],
            'digital' => ['label' => 'Digitaal', 'style' => 'veilige_stand'],
            'stop' => ['label' => 'Stop', 'style' => 'storing'],
        ];
    @endphp

    <div class="mt-4 flex flex-wrap gap-2">
        @foreach ($modeButtons as $mode => $button)
            <form method="POST" action="{{ route('dashboard.mode') }}">
                @csrf
                <input type="hidden" name="mode" value="{{ $mode }}">

                <button
                    type="submit"
                    aria-pressed="{{ $confirmedMode === $mode ? 'true' : 'false' }}"
                    @class([
                        'rounded-xl border-2 px-4 py-2 text-sm font-semibold',
                        $statusStyles[$button['style']],
                        'ring-2 ring-[var(--esg-gold)] ring-offset-2' => $mode === $confirmedMode,
                        'opacity-50' => $confirmedMode !== null && $mode !== $confirmedMode,
                    ])
                >
                    @if ($confirmedMode === $mode) ✓ @endif
                    {{ $button['label'] }}
                </button>
            </form>
        @endforeach
    </div>
    <p class="mt-4 rounded-xl bg-[var(--esg-mist)] px-4 py-3 text-sm text-[var(--esg-petrol)]">
        <strong>Nu:</strong> {{ $statusHelp[$currentStatus] ?? '' }}
    </p>
</section>
