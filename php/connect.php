<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "ai_summarizer"
);

if(!$conn){

    die("Kết nối thất bại");
}
mysqli_set_charset($conn, "utf8mb4");
?>
