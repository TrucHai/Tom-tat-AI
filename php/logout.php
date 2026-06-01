<?php
session_start();
session_destroy();

// 👇 chuyển về trang login
header("Location: ../page/login.html");
exit;