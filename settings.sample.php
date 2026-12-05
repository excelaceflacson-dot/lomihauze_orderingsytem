<?php
/*
 * Settings for Lomi House.
 * On your own computer (XAMPP) these values work as they are.
 * For hosting: copy this file to settings.php and put in the values from your hosting account.
 * settings.php is listed in .gitignore, so your passwords are never uploaded to GitHub.
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'lomi_house',
    'db_user' => 'root',
    'db_password' => '',

    'staff_name' => 'staff',
    // Make your own hash at index.php?p=password and paste it here.
    'staff_password_hash' => '',
    // Accepted only on this computer (XAMPP) and only while staff_password_hash is empty.
    'demo_password' => 'lomihouse2026',

    // true: anyone can look at the pages, only staff can change records. false: everything needs a sign-in.
    'guests_can_view' => true,
];
