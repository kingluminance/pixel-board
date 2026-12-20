<?php
require 'inc/bootstrap.php';

$_SESSION = [];
session_destroy();
session_start();
flash('로그아웃했어요.', 'info');
redirect('index.php');
