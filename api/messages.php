<?php
require 'common.php';
require 'common_lists.php';
// Fariimaha Contact Us (admin) / Contact messages
manage('messages', ['first_name' => 'text', 'last_name' => 'text', 'email' => 'email', 'phone' => 'text', 'message' => 'text']);
