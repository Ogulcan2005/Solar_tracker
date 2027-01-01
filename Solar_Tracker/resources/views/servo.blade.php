@extends('layouts.dashboard')

@section('title', 'Servo besturing')
@section('page-name', 'Servo besturing')
@section('footer-note', 'Handmatige servo-bediening · ESG tech kleuren')

@section('content')
    <div class="mb-6 rounded-2xl border-2 border-[var(--esg-mist)] bg-white p-5 shadow-sm">
        <p class="inline-block rounded-full bg-[var(--esg-gold)] px-3 py-1 text-xs font-bold text-[var(--esg-petrol)]">
            Digitale bediening
        </p>
        <h1 class="mt-3 text-2xl font-bold text-[var(--esg-petrol)]">Servo besturing</h1>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-[var(--esg-teal)]">
            Stel de hoogte en draaiing van het zonnepaneel in met de knoppen of voer zelf een hoek in.
        </p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border-2 border-[var(--esg-mist)] bg-white p-5 shadow-sm" data-servo="servo1" data-min="0" data-max="35" data-init="0">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--esg-gold)] text-sm font-bold text-[var(--esg-petrol)]">1</span>
                <div>
                    <h2 class="text-lg font-bold text-[var(--esg-petrol)]">Hoogte poot</h2>
                    <p class="mt-1 text-sm text-[var(--esg-teal)]">Instelbaar van 0 tot 35 graden</p>
                </div>
            </div>

            <form class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end" data-form>
                <label class="block flex-1 text-sm font-medium text-[var(--esg-teal)]">
                    Hoek (graden)
                    <input
                        class="mt-1 w-full rounded-xl border border-[var(--esg-mist)] px-3 py-2 text-[var(--esg-petrol)] focus:border-[var(--esg-teal)] focus:outline-none focus:ring-2 focus:ring-[var(--esg-teal)]/20"
                        type="number"
                        data-hoek
                        value="35"
                        min="0"
                        max="35"
                        required
                    >
                </label>
                <button
                    class="rounded-xl bg-[var(--esg-petrol)] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--esg-teal)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--esg-teal)]"
                    type="submit"
                >
                    Verstuur
                </button>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button class="touch-none rounded-xl border border-[var(--esg-mist)] px-4 py-2 text-sm font-semibold text-[var(--esg-petrol)] transition-colors hover:bg-[var(--esg-mist)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--esg-teal)]" type="button" data-stap="-1">↓ Omlaag (-)</button>
                <button class="touch-none rounded-xl border border-[var(--esg-mist)] px-4 py-2 text-sm font-semibold text-[var(--esg-petrol)] transition-colors hover:bg-[var(--esg-mist)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--esg-teal)]" type="button" data-stap="1">↑ Omhoog (+)</button>
                <p class="rounded-xl bg-[var(--esg-mist)] px-4 py-2 text-sm text-[var(--esg-petrol)]">
                    Huidige hoek: <strong class="tabular-nums" data-display>0</strong>°
                </p>
            </div>
            <p class="mt-4 min-h-5 text-sm font-semibold" data-status aria-live="polite"></p>
        </section>

        <section class="rounded-2xl border-2 border-[var(--esg-mist)] bg-white p-5 shadow-sm" data-servo="servo2" data-min="0" data-max="180" data-init="90">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--esg-gold)] text-sm font-bold text-[var(--esg-petrol)]">2</span>
                <div>
                    <h2 class="text-lg font-bold text-[var(--esg-petrol)]">Draaiing</h2>
                    <p class="mt-1 text-sm text-[var(--esg-teal)]">Instelbaar van 0 tot 180 graden</p>
                </div>
            </div>

            <form class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end" data-form>
                <label class="block flex-1 text-sm font-medium text-[var(--esg-teal)]">
                    Hoek (graden)
                    <input
                        class="mt-1 w-full rounded-xl border border-[var(--esg-mist)] px-3 py-2 text-[var(--esg-petrol)] focus:border-[var(--esg-teal)] focus:outline-none focus:ring-2 focus:ring-[var(--esg-teal)]/20"
                        type="number"
                        data-hoek
                        value="90"
                        min="0"
                        max="180"
                        required
                    >
                </label>
                <button
                    class="rounded-xl bg-[var(--esg-petrol)] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[var(--esg-teal)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--esg-teal)]"
                    type="submit"
                >
                    Verstuur
                </button>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button class="touch-none rounded-xl border border-[var(--esg-mist)] px-4 py-2 text-sm font-semibold text-[var(--esg-petrol)] transition-colors hover:bg-[var(--esg-mist)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--esg-teal)]" type="button" data-stap="-1">⬅ Links (-)</button>
                <button class="touch-none rounded-xl border border-[var(--esg-mist)] px-4 py-2 text-sm font-semibold text-[var(--esg-petrol)] transition-colors hover:bg-[var(--esg-mist)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--esg-teal)]" type="button" data-stap="1">Rechts (+) ➡</button>
                <p class="rounded-xl bg-[var(--esg-mist)] px-4 py-2 text-sm text-[var(--esg-petrol)]">
                    Huidige hoek: <strong class="tabular-nums" data-display>90</strong>°
                </p>
            </div>
            <p class="mt-4 min-h-5 text-sm font-semibold" data-status aria-live="polite"></p>
        </section>
    </div>
@endsection

@push('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@push('scripts')
    <script>
        const controls = Array.from(document.querySelectorAll("[data-servo]")).map(element => ({
            element,
            servo: element.dataset.servo,
            min: Number(element.dataset.min),
            max: Number(element.dataset.max),
            hoek: Number(element.dataset.init),
            input: element.querySelector("[data-hoek]"),
            display: element.querySelector("[data-display]"),
            status: element.querySelector("[data-status]"),
            timer: null,
            bezig: false,
            wachtend: null
        }));

        const updateUI = (control, value) => {
            control.hoek = Math.max(control.min, Math.min(control.max, parseInt(value, 10) || 0));
            control.input.value = control.display.textContent = control.hoek;
        };

        async function stuur(control, value) {
            updateUI(control, value);
            if (control.bezig) {
                control.wachtend = control.hoek;
                return;
            }

            control.bezig = true;
            control.wachtend = null;
            const doel = control.hoek;

            try {
                const res = await fetch("{{ route('servo.move') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({ servo: control.servo, hoek: doel })
                });
                const data = await res.json();
                control.status.style.color = data.ok ? "green" : "red";
                control.status.textContent = data.message || "Fout bij versturen.";
            } catch (e) {
                control.status.style.color = "red";
                control.status.textContent = "Netwerkfout: " + e.message;
            } finally {
                control.bezig = false;
                if (control.wachtend !== null && control.wachtend !== doel) {
                    stuur(control, control.wachtend);
                }
            }
        }

        const stop = control => {
            clearInterval(control.timer);
            control.timer = null;
        };

        controls.forEach(control => {
            control.element.querySelectorAll("[data-stap]").forEach(button => {
                const stap = Number(button.dataset.stap);
                button.addEventListener("pointerdown", event => {
                    event.preventDefault();
                    stop(control);
                    stuur(control, control.hoek + stap);
                    control.timer = setInterval(() => {
                        if (control.hoek + stap < control.min || control.hoek + stap > control.max) {
                            return stop(control);
                        }
                        stuur(control, control.hoek + stap);
                    }, 250);
                });
            });

            control.input.addEventListener("input", event => updateUI(control, event.target.value));
            control.element.querySelector("[data-form]").addEventListener("submit", event => {
                event.preventDefault();
                stuur(control, control.input.value);
            });
        });

        ["pointerup", "pointercancel"].forEach(eventName => {
            window.addEventListener(eventName, () => controls.forEach(stop));
        });
    </script>
@endpush
