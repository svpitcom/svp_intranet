<?php
abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data);
        $viewFile = BASE_PATH . "/app/Views/{$view}.php";
        if (!is_file($viewFile)) throw new LogicException('View not found');
        $baseLevel = ob_get_level();
        try {
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            ob_start();
            require BASE_PATH . "/app/Views/layouts/{$layout}.php";
            $html = ob_get_clean();
        } catch (Throwable $error) {
            while (ob_get_level() > $baseLevel) ob_end_clean();
            throw $error;
        }
        echo $html;
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . APP_URL . $path);
        exit;
    }

    protected function input(string $key, $default = null)
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($value) ? ($key === 'password' ? $value : trim($value)) : $default;
    }

    protected function currentUser(): ?array
    {
        return Session::get('user');
    }
}
