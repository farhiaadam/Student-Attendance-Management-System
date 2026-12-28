<?php
require 'common.php';
require 'common_lists.php';
manage('enrollments', ['student_id' => '@students', 'class_id' => '@classes']);
