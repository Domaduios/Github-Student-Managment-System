<?php
require_once dirname(__DIR__) . '/backend/session_compat.php';
app_start_session();
app_destroy_session();
header("Location: login.php");
exit();
