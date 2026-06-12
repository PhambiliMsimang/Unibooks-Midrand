<?php
require_once __DIR__ . '/includes/auth.php';
logout();
session_start();
flash('You have been logged out.');
redirect('index.php');
