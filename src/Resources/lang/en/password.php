<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Customer Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    // Views Header
    'header_change' => 'change password',
    'header_change_text' => 'You can change your password here.',
    'header_pw_forgotten' => 'forgotten password',

    'id' => 'ID',
    'password' => 'password',
    'password-current' => 'current password',
    'password-new' => 'new password',
    'password-confirm' => 'remember password',

    // Forgotten / change password
    'link_angefordert' => 'If an account exists for this e-mail address, we have sent you a link to reset your password. Please check your inbox (and your spam folder).',
    'link_angefordert_kennung' => 'If an account exists for your input, we have sent a link to reset your password to the stored e-mail address. Please check your inbox (and your spam folder).',
    'forgotten_text_email' => 'Enter your e-mail address — we will send you a reset link.',
    'forgotten_text_benutzername' => 'Enter your username — we will send a reset link to the stored e-mail address.',
    'forgotten_text_beides' => 'Enter your username or e-mail address — we will send a reset link to the stored e-mail address. If the e-mail address is shared, please use your username.',
    'header_link_angefordert' => 'Please check your inbox',
    'reset_text' => 'Enter your new password.',
    'reset_titel' => 'Set new password',
    'reset_link_senden' => 'Send reset link',
    'zurueck_zum_login' => 'Back to login',
    'link_ungueltig' => 'The password reset link is invalid or has expired. Please request a new link.',
    'abgelaufen' => 'Your password has expired. For security reasons, please set a new one.',
    'geaendert' => 'Your password has been changed',
    'bereits_verwendet' => 'The password must not match one of your recently used passwords.',
    'haeufig' => 'This password is too common. Please choose a different one.',
    'mail' => [
        'betreff' => 'Reset password',
        'einleitung' => 'You are receiving this e-mail because a password reset was requested for your account. The link is valid for :minutes minutes.',
        'button' => 'Reset password',
        'ignorieren' => 'If you did not request this, ignore this e-mail. Your password remains unchanged.',
    ],

    // Meldungen
    'MsgAddSuccess' => 'Add a new right',
    'MsgEditSuccess' => 'Edit the right',
    'MsgDeleteSuccess' => 'Delte the riht',
];
