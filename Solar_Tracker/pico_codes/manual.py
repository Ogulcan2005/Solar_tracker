from machine import Pin, PWM
from time import ticks_ms, ticks_diff

servo1 = None
servo2 = None

# Knoppen
knop_links = Pin(16, Pin.IN, Pin.PULL_UP)
knop_rechts = Pin(17, Pin.IN, Pin.PULL_UP)
knop_omhoog = Pin(18, Pin.IN, Pin.PULL_UP)
knop_omlaag = Pin(19, Pin.IN, Pin.PULL_UP)

# Beginstanden (gelijk aan digital.py en automatic.py)
hoek1 = 35    # Servo 1 (GP15): Kantelen (0 - 35 graden)
hoek2 = 90   # Servo 2 (GP14): Draaien links/rechts (0 - 180 graden)

laatste_tijd = 0

# Servo naar een hoek bewegen
def servo_naar(servo, hoek):
    if servo is not None:
        pulse_us = 500 + (hoek / 180) * 2000
        duty = int(pulse_us * 65535 / 20000)
        servo.duty_u16(duty)

# Handmatige stand starten
def start():
    global servo1, servo2, hoek1, hoek2, laatste_tijd

    print("Handmatige stand gestart")

    servo1 = PWM(Pin(15))
    servo1.freq(50)

    servo2 = PWM(Pin(14))
    servo2.freq(50)

    hoek1 = 35
    hoek2 = 90

    servo_naar(servo1, hoek1)
    servo_naar(servo2, hoek2)
    print(f"Startpositie -> Servo 1: {hoek1}° | Servo 2: {hoek2}°")

    laatste_tijd = ticks_ms()

# Handmatige stand uitvoeren
def update():
    global hoek1, hoek2, laatste_tijd

    tijd = ticks_ms()

    if ticks_diff(tijd, laatste_tijd) < 100:
        return

    # Links / Rechts bestuurt Servo 2 (GP14, 0 - 180 graden)
    if knop_links.value() == 0:
        nieuwe_hoek = max(0, hoek2 - 1)
        if nieuwe_hoek != hoek2:
            hoek2 = nieuwe_hoek
            servo_naar(servo2, hoek2)
            print(f"Servo 2 (draaien) staat nu op: {hoek2}°")

    elif knop_rechts.value() == 0:
        nieuwe_hoek = min(180, hoek2 + 1)
        if nieuwe_hoek != hoek2:
            hoek2 = nieuwe_hoek
            servo_naar(servo2, hoek2)
            print(f"Servo 2 (draaien) staat nu op: {hoek2}°")

    # Omhoog / Omlaag bestuurt Servo 1 (GP15, 0 - 35 graden)
    elif knop_omhoog.value() == 0:
        nieuwe_hoek = min(35, hoek1 + 1)
        if nieuwe_hoek != hoek1:
            hoek1 = nieuwe_hoek
            servo_naar(servo1, hoek1)
            print(f"Servo 1 (kantelen) staat nu op: {hoek1}°")

    elif knop_omlaag.value() == 0:
        nieuwe_hoek = max(0, hoek1 - 1)
        if nieuwe_hoek != hoek1:
            hoek1 = nieuwe_hoek
            servo_naar(servo1, hoek1)
            print(f"Servo 1 (kantelen) staat nu op: {hoek1}°")

    laatste_tijd = tijd

# Handmatige stand stoppen
def stop():
    global servo1, servo2

    if servo1 is not None:
        servo1.deinit()
        servo1 = None

    if servo2 is not None:
        servo2.deinit()
        servo2 = None

    print("Handmatige stand gestopt")


