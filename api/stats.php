<?php
// Tirooyinka dashboard-ka / Dashboard totals
require 'common.php';
/** @var string $role */
/** @var int $uid */

function total($sql, $params = []) {
    return (int) select($sql, $params)[0]['n'];
}

if ($role !== 'admin') reply(false, 'Access denied', null, 403);
$cards = [];
foreach (['students', 'lecturers', 'faculties', 'departments', 'courses', 'classes'] as $t) {
    $cards[ucfirst($t)] = total("SELECT COUNT(*) n FROM $t");
}
foreach (['Present', 'Absent'] as $st) {
    $cards["$st today"] = total('SELECT COUNT(*) n FROM attendance a JOIN attendance_sessions s ON s.id = a.session_id
        WHERE s.session_date = CURDATE() AND a.status = ?', [$st]);
}
reply(true, '', $cards);
