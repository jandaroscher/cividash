<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'Diese Anmeldedaten stimmen nicht mit unseren Aufzeichnungen überein.',
    'password' => 'Das angegebene Passwort ist falsch.',
    'throttle' => 'Zu viele Anmeldeversuche. Bitte versuchen Sie es in :seconds Sekunden erneut.',

    // Custom auth messages
    'login_success' => 'Erfolgreich angemeldet.',
    'lockout' => 'Zu viele fehlgeschlagene Anmeldeversuche. Die Anmeldung ist für eine Minute gesperrt.|Zu viele fehlgeschlagene Anmeldeversuche. Die Anmeldung ist für :minutes Minuten gesperrt.',
    'two_factor_admin_login_required' => 'Für dieses Konto ist die Zwei-Faktor-Anmeldung eingerichtet oder vorgeschrieben. Bitte im Admin anmelden.',
    'password_login_disabled' => 'Die Anmeldung mit Passwort ist deaktiviert. Bitte über den zentralen Login anmelden.',
    'logout_success' => 'Erfolgreich abgemeldet.',
];
