<?php
final class RequestFailure
{
    public static function respond(Throwable $error): void
    {
        $id = bin2hex(random_bytes(8));
        $cause = $error->getPrevious() ?? $error;
        $status = $error instanceof DatabaseUnavailable ? 503 : 500;
        error_log(json_encode([
            'request_id' => $id,
            'http_status' => $status,
            'exception' => $cause::class,
            'code' => (string) $cause->getCode(),
            'driver_code' => $cause instanceof PDOException ? ($cause->errorInfo[1] ?? null) : null,
            'file' => basename($cause->getFile()),
            'line' => $cause->getLine(),
        ], JSON_INVALID_UTF8_SUBSTITUTE));

        // Avoid appending an error page to a download that has already started.
        if (headers_sent()) return;
        header_remove('Content-Disposition');
        header_remove('Content-Length');
        header_remove('Location');
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Request-ID: ' . $id);
        echo $status === 503
            ? 'ฐานข้อมูลไม่พร้อมใช้งานชั่วคราว กรุณาลองใหม่ภายหลัง'
            : 'ระบบดำเนินการไม่สำเร็จ กรุณาติดต่อผู้ดูแลระบบ';
        echo "\nรหัสอ้างอิง " . $id;
    }
}
