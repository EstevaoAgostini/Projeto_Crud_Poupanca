<?php
require __DIR__ . '/funcoes.php';
$_SESSION = [];
session_destroy();
responder(['ok' => true]);
