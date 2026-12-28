<?php
require 'common.php';
require 'common_lists.php';
manage('departments', ['name' => 'text', 'faculty_id' => '@faculties']);
