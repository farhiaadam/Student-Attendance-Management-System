<?php
require 'common.php';
require 'common_lists.php';
manage('attendance_sessions', ['class_id' => '@classes', 'session_date' => 'date', 'topic' => 'text']);
