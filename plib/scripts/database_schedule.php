<?php
/** Idempotent registration for existing installations: plesk bin extension --exec stingyscan database_schedule.php */
pm_Context::init('stingyscan');
require_once dirname(__DIR__).'/library/VtDbBackground.php';
echo json_encode(VtDbBackground::registerTask(),JSON_UNESCAPED_SLASHES)."\n";
