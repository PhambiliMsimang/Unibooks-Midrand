<?php
require_once __DIR__ . '/../includes/auth.php';
logout();
session_start();
flash('Logged out of the admin console.');
redirect('login.php');
