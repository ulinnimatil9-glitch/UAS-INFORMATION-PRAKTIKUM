<?php
require 'includes/auth.php';
redirect(empty($_SESSION['user']) ? 'login.php' : 'dashboard.php');
