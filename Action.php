<?php

namespace TypechoPlugin\ThemeDemo;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * 前台主题选择器请求处理
 */
class Action
{
    /**
     * 处理请求
     *
     * @return void
     */
    public static function handle()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::response(false, '不支持的请求方式。', 405);
        }

        if (!self::verifyRequestOrigin()) {
            self::response(false, '请求来源验证失败。', 403);
        }

        if (!Plugin::canUseSelector()) {
            self::response(false, '没有权限使用主题选择器。', 403);
        }

        $action = isset($_POST['themedemo_action'])
            ? (string) $_POST['themedemo_action']
            : '';

        switch ($action) {
            case 'switch':
                self::switchTheme();
                break;

            case 'reset':
                self::resetTheme();
                break;

            default:
                self::response(false, '无效的操作。', 400);
        }
    }

    /**
     * 切换主题
     *
     * @return void
     */
    private static function switchTheme()
    {
        $themeName = isset($_POST['theme'])
            ? trim((string) $_POST['theme'])
            : '';

        if ($themeName === '') {
            self::response(false, '请选择一个主题。', 400);
        }

        if (!Plugin::check($themeName)) {
            self::response(false, '主题不存在或目录无效。', 400);
        }

        Plugin::setPreviewCookie($themeName);

        self::response(true, '主题切换成功。');
    }

    /**
     * 退出主题预览
     *
     * @return void
     */
    private static function resetTheme()
    {
        Plugin::clearPreviewCookie();

        self::response(true, '已退出主题预览。');
    }

    /**
     * 验证请求来源
     *
     * @return bool
     */
    private static function verifyRequestOrigin()
    {
        $requestHost = isset($_SERVER['HTTP_HOST'])
            ? strtolower((string) $_SERVER['HTTP_HOST'])
            : '';

        if ($requestHost === '') {
            return false;
        }

        $origin = '';

        if (!empty($_SERVER['HTTP_ORIGIN'])) {
            $origin = (string) $_SERVER['HTTP_ORIGIN'];
        } elseif (!empty($_SERVER['HTTP_REFERER'])) {
            $origin = (string) $_SERVER['HTTP_REFERER'];
        }

        if ($origin === '') {
            return false;
        }

        $originHost = parse_url($origin, PHP_URL_HOST);

        if (!is_string($originHost) || $originHost === '') {
            return false;
        }

        if (strpos($requestHost, '[') === 0) {
            $requestHost = preg_replace('/\]:[0-9]+$/', ']', $requestHost);
        } else {
            $requestHost = preg_replace('/:[0-9]+$/', '', $requestHost);
        }

        return hash_equals(
            strtolower($requestHost),
            strtolower($originHost)
        );
    }

    /**
     * 输出 JSON 并终止请求
     *
     * @param bool $success
     * @param string $message
     * @param int $status
     * @return void
     */
    private static function response($success, $message, $status = 200)
    {
        http_response_code($status);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        echo json_encode(
            [
                'success' => (bool) $success,
                'message' => (string) $message,
            ],
            JSON_UNESCAPED_UNICODE
        );

        exit;
    }
}
