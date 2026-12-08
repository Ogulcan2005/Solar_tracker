<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Servo Besturing</title>
    <style>
        body { font-family: sans-serif; padding: 2rem; user-select: none; }
        .servo { margin-top: 2rem; }
        .knoppen { margin-top: 1rem; display: flex; gap: 0.75rem; align-items: center; }
        button { padding: 0.6rem 1rem; font-size: 1rem; cursor: pointer; touch-action: none; }
    </style>
</head>
<body>
    <h1>Servo Besturen</h1>

    <section class="servo" data-servo="servo1" data-min="0" data-max="35" data-init="0">
        <h2>Servo 1 - hoogte poot (0 - 35 graden)</h2>
        <form data-form>
            <label>Hoek:
                <input type="number" data-hoek value="0" min="0" max="35" required>
            </label>
            <button type="submit">Verstuur</button>
        </form>
        <div class="knoppen">
            <button type="button" data-stap="-1">↓ Omlaag (-)</button>
            <button type="button" data-stap="1">↑ Omhoog (+)</button>
            <span>Huidige hoek: <strong data-display>0</strong>°</span>
        </div>
        <p data-status style="font-weight: bold;" aria-live="polite"></p>
    </section>

    <section class="servo" data-servo="servo2" data-min="0" data-max="180" data-init="90">
        <h2>Servo 2 - draaiing (0 - 180 graden)</h2>
        <form data-form>
            <label>Hoek:
                <input type="number" data-hoek value="90" min="0" max="180" required>
            </label>
            <button type="submit">Verstuur</button>
        </form>
        <div class="knoppen">
            <button type="button" data-stap="-1">⬅ Links (-)</button>
            <button type="button" data-stap="1">Rechts (+) ➡</button>
            <span>Huidige hoek: <strong data-display>90</strong>°</span>
        </div>
        <p data-status style="font-weight: bold;" aria-live="polite"></p>
    </section>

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
</body>
</html>
