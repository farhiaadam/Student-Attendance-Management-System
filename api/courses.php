<?php
require 'common.php';
require 'common_lists.php';
manage('courses', ['name' => 'text', 'department_id' => '@departments', 'semester' => ['1','2','3','4','5','6','7','8']]);
