<?php
// Content-ka public-ka ah (login looma baahna) / Public home page content
require '../config/config.php';
respond(true, '', rows($conn, "SELECT id, title, content, place FROM pages ORDER BY id"));
