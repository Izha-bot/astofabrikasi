<?php
class Controller
{
    protected function view($view, $data = [])
    {
        $view = str_replace(['..', '\\'], '', (string) $view);
        if (!preg_match('/^[a-zA-Z0-9_\/-]+$/', $view)) {
            http_response_code(400);
            exit('View tidak valid.');
        }

        $file = dirname(__DIR__) . '/views/' . $view . '.php';
        if (!is_file($file)) {
            http_response_code(404);
            exit('Halaman tidak ditemukan.');
        }

        extract($data);
        require $file;
    }

    protected function model($model)
    {
        if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', (string) $model)) {
            throw new InvalidArgumentException('Model tidak valid.');
        }

        $file = dirname(__DIR__) . '/models/' . $model . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Model {$model} tidak ditemukan.");
        }

        require_once $file;
        return new $model;
    }

    public function redirect($url)
    {
        $baseUrl = $this->getBaseUrl();
        $target = ltrim((string) $url, '/');
        header('Location: ' . $baseUrl . ($target !== '' ? '/' . $target : ''));
        exit;
    }

    protected function setFlash($message, $type = 'info')
    {
        $_SESSION['flash'] = [
            'message' => (string) $message,
            'type'    => (string) $type,
        ];
    }

    protected function pullFlash(): array
    {
        $flash = ['message' => '', 'message_type' => ''];
        if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
            $flash['message'] = (string) ($_SESSION['flash']['message'] ?? '');
            $flash['message_type'] = (string) ($_SESSION['flash']['type'] ?? 'info');
            unset($_SESSION['flash']);
        }
        return $flash;
    }

    protected function requireRole($roles)
    {
        $allowed = is_array($roles) ? $roles : [$roles];
        if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
            $this->redirect('auth/login');
        }
        if (!in_array($_SESSION['role'] ?? '', $allowed, true)) {
            $this->redirectAfterRole($_SESSION['role'] ?? '');
        }
    }

    protected function redirectAfterRole($role)
    {
        if ($role === 'admin') {
            $this->redirect('admin');
        } elseif ($role === 'welder') {
            $this->redirect('welder');
        } elseif ($role === 'user') {
            $this->redirect('dashboard');
        }
        $this->redirect('auth/login');
    }

    protected function jsonResponse(array $payload, int $statusCode = 200)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        $flags = JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
        $json = json_encode($payload, $flags);
        if ($json === false) {
            error_log('Asto Fabrikasi json_encode failed: ' . json_last_error_msg());
            $json = '{"status":"error","message":"Gagal memproses respons server (JSON)."}';
        }
        echo $json;
        exit;
    }

    protected function getBaseUrl()
    {
        if (defined('BASEURL')) {
            return BASEURL;
        }
        return get_base_url();
    }
}
