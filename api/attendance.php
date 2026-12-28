<?php
require 'common.php';
require 'common_lists.php';
manage('attendance', ['session_id' => '@sessions', 'student_id' => '@students', 'status' => ['Present','Absent','Late']]);
