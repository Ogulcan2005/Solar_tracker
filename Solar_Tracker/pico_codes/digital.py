from machine import Pin, PWM

servo1 = None
servo2 = None

# Huidige hoeken
hoek1 = 35
hoek2 = 90

# Gewenste hoeken
doel1 = 35
doel2 = 90


# Servo naar een hoek bewegen
def servo_naar(servo, hoek):
    if servo is not None:
        pulse_us = 500 + (hoek / 180) * 2000
        duty = int(pulse_us * 65535 / 20000)
        servo.duty_u16(duty)


# Digitale stand starten
def start():
    global servo1, servo2
    global hoek1, hoek2, doel1, doel2

    print("Digitale stand gestart")

    servo1 = PWM(Pin(15))
    servo1.freq(50)

    servo2 = PWM(Pin(14))
    servo2.freq(50)

    hoek1 = 35
    hoek2 = 90

    doel1 = 35
    doel2 = 90

    servo_naar(servo1, hoek1)
    servo_naar(servo2, hoek2)
    print(f"Startpositie -> Servo 1: {hoek1}° | Servo 2: {hoek2}°")


# MQTT-berichten ontvangen
def bericht_ontvangen(topic, bericht):
    global doel1, doel2

    try:
        waarde = int(bericht)

        if topic == b"mijnproject/pico/servo1":
            doel1 = max(0, min(35, waarde))
            print(f"Nieuw doel -> Servo 1: {doel1}°")

        elif topic == b"mijnproject/pico/servo2":
            doel2 = max(0, min(180, waarde))
            print(f"Nieuw doel -> Servo 2: {doel2}°")

    except:
        print("Ongeldige servo waarde ontvangen")


# Digitale stand uitvoeren
def update():
    global hoek1, hoek2

    # Servo 1 rustig naar de doelhoek bewegen
    if hoek1 != doel1:
        hoek1 += 1 if hoek1 < doel1 else -1
        servo_naar(servo1, hoek1)
        if hoek1 == doel1:
            print(f"Servo 1 staat nu op: {hoek1}°")

    # Servo 2 rustig naar de doelhoek bewegen
    if hoek2 != doel2:
        hoek2 += 1 if hoek2 < doel2 else -1
        servo_naar(servo2, hoek2)
        if hoek2 == doel2:
            print(f"Servo 2 staat nu op: {hoek2}°")


# Digitale stand stoppen
def stop():
    global servo1, servo2

    if servo1 is not None:
        servo1.deinit()
        servo1 = None

    if servo2 is not None:
        servo2.deinit()
        servo2 = None

    print("Digitale stand gestopt")

