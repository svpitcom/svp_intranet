<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/regression.php';
$start = $checks;
$_SESSION['user'] = ['svp_user_id'=>1,'is_active'=>1,'user_role'=>'admin'];
Database::$db = new PDO('sqlite::memory:');
try {
    (new AnnouncementController())->show('1');
    check(false, 'SQL error masked by announcement controller');
} catch (PDOException $e) {
    check(true, 'SQL error propagated to the exception handler');
}
class DatabaseUnavailable extends RuntimeException {}
$logFile = tempnam(sys_get_temp_dir(), 'svp-test-');
$priorLog = ini_set('error_log', $logFile);
try {
    $internal = new PDOException('SQL error: sensitive-value');
    foreach ([500=>$internal, 503=>new DatabaseUnavailable('internal', 0, $internal)] as $status=>$error) {
        ob_start();
        RequestFailure::respond($error);
        $body = ob_get_clean();
        check(http_response_code() === $status, 'error status '.$status);
        check(!str_contains($body, 'sensitive-value') && !str_contains($body, __DIR__), 'filtered response');
        check(preg_match('/[a-f0-9]{16}$/D', $body, $id) === 1, 'response has request ID');
        $log = file_get_contents($logFile);
        check(str_contains($log, $id[0]) && str_contains($log, 'PDOException') && !str_contains($log, 'sensitive-value'), 'correlated and sanitized log');
    }
} finally {
    ini_set('error_log', $priorLog);
    unlink($logFile);
    http_response_code(200);
}
echo 'PASS: '.($checks-$start)." request failure checks\n";
