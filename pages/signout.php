<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
// Sign out (only as a POST form with the token, so another website cannot sign you out).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && token_is_valid()) {
    sign_out();
    note('ok', 'You are signed out. Salamat!');
}
go('kitchen');
