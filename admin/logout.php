<?php
require_once 'includes/init.php';

$_SESSION = [];
session_destroy();
redirecionar('login.php');
