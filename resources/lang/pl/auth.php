<?php

return [
    'sign_in' => 'Zaloguj się',
    'go_to_login' => 'Przejdź do logowania',
    'failed' => 'Nie znaleziono konta pasującego do podanych danych.',

    'forgot_password' => [
        'label' => 'Zapomniałeś hasła?',
        'label_help' => 'Wprowadź adres email swojego konta, aby otrzymać instrukcje resetowania hasła.',
        'button' => 'Odzyskaj konto',
    ],

    'reset_password' => [
        'button' => 'Zresetuj i zaloguj się',
    ],

    'two_factor' => [
        'label' => 'Token 2FA',
        'label_help' => 'To konto wymaga drugiego etapu uwierzytelniania, aby kontynuować. Wprowadź kod wygenerowany przez swoje urządzenie, aby dokończyć logowanie.',
        'checkpoint_failed' => 'Token uwierzytelniania dwuskładnikowego był nieprawidłowy.',
    ],

    'throttle' => 'Zbyt wiele prób logowania. Spróbuj ponownie za :seconds sekund.',
    'password_requirements' => 'Hasło musi mieć co najmniej 8 znaków długości i powinno być unikalne dla tej strony.',
    '2fa_must_be_enabled' => 'Administrator wymaga, aby uwierzytelnianie dwuskładnikowe było włączone na Twoim koncie, aby korzystać z panelu.',
];