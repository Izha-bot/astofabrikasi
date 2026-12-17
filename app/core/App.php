<?php
class App
{
    protected $controller = 'HomeController';
    protected $method = 'index';
    protected $params = [];

    public function __construct()
    {
        $url = $this->parseUrl();

        if (isset($url[0]) && preg_match('/^[a-zA-Z][a-zA-Z0-9]*$/', $url[0])) {
            $controllerName = ucfirst($url[0]) . 'Controller';
            $controllerFile = dirname(__DIR__) . '/controllers/' . $controllerName . '.php';
            if (is_file($controllerFile)) {
                $this->controller = $controllerName;
                unset($url[0]);
            }
        }

        $controllerPath = dirname(__DIR__) . '/controllers/' . $this->controller . '.php';
        require_once $controllerPath;
        $this->controller = new $this->controller;

        if (isset($url[1]) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $url[1]) && $this->isAllowedMethod($url[1])) {
            $this->method = $url[1];
            unset($url[1]);
        }

        if (!empty($url)) {
            $this->params = array_values($url);
        }

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    private function isAllowedMethod($method)
    {
        $reflection = new ReflectionClass($this->controller);
        if (!$reflection->hasMethod($method)) {
            return false;
        }

        $refMethod = $reflection->getMethod($method);
        return $refMethod->isPublic()
            && !$refMethod->isConstructor()
            && $refMethod->getDeclaringClass()->getName() === $reflection->getName();
    }

    public function parseUrl()
    {
        if (!isset($_GET['url'])) {
            return [];
        }

        $url = trim($_GET['url'], '/');
        $url = str_replace(['..', '\\'], '', $url);
        $url = filter_var($url, FILTER_UNSAFE_RAW, FILTER_FLAG_STRIP_LOW | FILTER_FLAG_STRIP_HIGH);
        if ($url === '') {
            return [];
        }

        return explode('/', $url);
    }
}
