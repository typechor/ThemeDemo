<?php

namespace TypechoPlugin\ThemeDemo;

use Typecho\Cookie;
use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Radio;
use Typecho\Widget\Helper\Form\Element\Text;
use Utils\Helper;
use Widget\Archive;
use Widget\User;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * 主题预览
 *
 * @package ThemeDemo
 * @author shingchi
 * @version 2.1.0
 * @link https://github.com/typechor/ThemeDemo
 */
class Plugin implements PluginInterface
{
    /**
     * Cookie 名称
     */
    private const COOKIE_KEY = '__typecho_theme';

    /**
     * 激活插件
     */
    public static function activate()
    {
        Archive::pluginHandle()->handleInit = [__CLASS__, 'setTheme'];
        Archive::pluginHandle()->footer = [__CLASS__, 'renderSelector'];
    }

    /**
     * 禁用插件
     *
     * 不主动删除访客的预览 Cookie。
     */
    public static function deactivate()
    {
    }

    /**
     * 插件配置
     *
     * @param Form $form
     */
    public static function config(Form $form)
    {
        $enabled = new Radio(
            'enabled',
            [
                '1' => '开启',
                '0' => '关闭',
            ],
            '1',
            '前台主题选择器',
            '是否在网站前台显示右下角主题选择器。'
        );

        $form->addInput($enabled);

        $access = new Radio(
            'access',
            [
                'admin' => '管理员模式',
                'public' => '公开模式',
            ],
            'admin',
            '使用权限',
            '管理员模式仅允许管理员使用；公开模式允许所有访客使用。'
        );

        $form->addInput($access);

        $expire = new Text(
            'expire',
            null,
            '24',
            'Cookie 有效期',
            '单位：小时。0 表示浏览器会话 Cookie，最大 720 小时（30 天）。'
        );

        $form->addInput($expire);
    }

    /**
     * 个人用户配置
     *
     * @param Form $form
     */
    public static function personalConfig(Form $form)
    {
    }

    /**
     * 获取插件配置
     *
     * @return object
     */
    public static function getConfig()
    {
        return Helper::options()->plugin('ThemeDemo');
    }

    /**
     * 获取 Cookie 有效期
     *
     * @return int
     */
    public static function getCookieExpire()
    {
        $config = self::getConfig();

        $hours = isset($config->expire)
            ? (int) $config->expire
            : 24;

        return max(0, min(720, $hours));
    }

    /**
     * 设置预览主题 Cookie
     *
     * @param string $themeName
     * @return void
     */
    public static function setPreviewCookie($themeName)
    {
        $hours = self::getCookieExpire();

        $expire = $hours > 0
            ? time() + $hours * 3600
            : 0;

        Cookie::set(
            self::COOKIE_KEY,
            $themeName,
            $expire
        );
    }

    /**
     * 删除预览主题 Cookie
     *
     * @return void
     */
    public static function clearPreviewCookie()
    {
        Cookie::delete(self::COOKIE_KEY);
    }

    /**
     * 判断当前用户是否为管理员
     *
     * @return bool
     */
    public static function isAdministrator()
    {
        try {
            $user = User::alloc();

            return $user->hasLogin()
                && $user->pass('administrator');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 判断是否允许使用主题选择器
     *
     * @return bool
     */
    public static function canUseSelector()
    {
        $config = self::getConfig();

        if (
            !isset($config->enabled)
            || (string) $config->enabled !== '1'
        ) {
            return false;
        }

        $access = isset($config->access)
            ? (string) $config->access
            : 'admin';

        if ($access === 'public') {
            return true;
        }

        return self::isAdministrator();
    }

    /**
     * 获取主题根目录
     *
     * @return string|false
     */
    private static function getThemeRoot()
    {
        return realpath(
            __TYPECHO_ROOT_DIR__ . __TYPECHO_THEME_DIR__
        ) ?: false;
    }

    /**
     * 获取主题目录
     *
     * 保留原有路径安全检查。
     *
     * @param string $theme
     * @return string|false
     */
    private static function getThemeDir($theme)
    {
        if (!is_string($theme) || $theme === '') {
            return false;
        }

        if (!preg_match('/\A[a-zA-Z0-9_-][a-zA-Z0-9._-]*\z/', $theme)) {
            return false;
        }

        $themeRoot = self::getThemeRoot();

        if ($themeRoot === false) {
            return false;
        }

        $themeDir = realpath(
            $themeRoot . DIRECTORY_SEPARATOR . $theme
        );

        if ($themeDir === false || !is_dir($themeDir)) {
            return false;
        }

        $prefix = rtrim($themeRoot, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR;

        if (strpos($themeDir, $prefix) !== 0) {
            return false;
        }

        return $themeDir;
    }

    /**
     * 获取所有已安装主题
     *
     * @return array
     */
    public static function getThemes()
    {
        $themeRoot = self::getThemeRoot();

        if ($themeRoot === false) {
            return [];
        }

        $directories = scandir($themeRoot);

        if ($directories === false) {
            return [];
        }

        $themes = [];

        foreach ($directories as $directory) {
            if ($directory === '.' || $directory === '..') {
                continue;
            }

            if (self::getThemeDir($directory) !== false) {
                $themes[] = $directory;
            }
        }

        natcasesort($themes);

        return array_values($themes);
    }

    /**
     * 设置预览主题
     *
     * 保留原有预览逻辑。
     *
     * @param Archive $widget
     * @return void
     */
    public static function setTheme($widget)
    {
        /**
         * 处理前台选择器 POST 请求。
         */
        if (
            $widget->request->isPost()
            && isset($_POST['themedemo_action'])
        ) {
            Action::handle();
            return;
        }

        $options = Helper::options();

        /** 处理主题预览请求 */
        if (
            $widget->request->isGet()
            && array_key_exists('theme', $_GET)
        ) {
            $themeName = $_GET['theme'];

            /** 主动退出主题预览 */
            if ($themeName === '') {
                Cookie::delete(self::COOKIE_KEY);

                /**
                 * 不需要手动设置主题。
                 * Archive 初始化时已经根据后台正式主题
                 * 设置了原始主题目录。
                 */
                return;
            }

            /** 合法主题：切换预览主题 */
            if (
                is_string($themeName)
                && self::check($themeName)
            ) {
                self::setPreviewCookie($themeName);
            }

            /** 无效主题：保留原有预览状态 */
        }

        /** 获取当前预览主题 */
        $themeName = Cookie::get(self::COOKIE_KEY);

        if ($themeName === null || $themeName === '') {
            return;
        }

        /** 验证 Cookie 中的主题名称 */
        if (
            !is_string($themeName)
            || !self::check($themeName)
        ) {
            Cookie::delete(self::COOKIE_KEY);
            return;
        }

        /** 获取主题目录 */
        $themeDir = self::getThemeDir($themeName);

        if ($themeDir === false) {
            Cookie::delete(self::COOKIE_KEY);
            return;
        }

        /** 设置当前请求的预览主题 */
        $options->theme = $themeName;

        /** 初始化主题配置 */
        self::initThemeConfig($options, $themeName, $themeDir);

        /** 确保主题名称不被配置项覆盖 */
        $options->theme = $themeName;

        /** 设置预览主题路径 */
        $widget->setThemeDir($themeDir . DIRECTORY_SEPARATOR);
    }

    /**
     * 初始化主题配置
     *
     * 保留原始实现。
     *
     * @param object $options
     * @param string $themeName
     * @param string $themeDir
     * @return void
     */
    private static function initThemeConfig($options, $themeName, $themeDir)
    {
        $configFile = $themeDir . DIRECTORY_SEPARATOR . 'functions.php';

        if (!is_file($configFile) || !is_readable($configFile)) {
            return;
        }

        require_once $configFile;

        if (!function_exists('themeConfig')) {
            return;
        }

        $form = new Form();

        themeConfig($form);

        $defaultConfig = $form->getValues();

        if (!is_array($defaultConfig)) {
            return;
        }

        $storedConfig = $options->{'theme:' . $themeName} ?? '';

        $savedConfig = self::decodeThemeConfig($storedConfig);

        $config = array_replace($defaultConfig, $savedConfig);

        $options->{'theme:' . $themeName} = serialize($config);

        foreach ($config as $key => $value) {
            $options->{$key} = $value;
        }
    }

    /**
     * 解码主题配置
     *
     * 保留原始实现。
     *
     * @param mixed $config
     * @return array
     */
    private static function decodeThemeConfig($config)
    {
        if (!is_string($config) || $config === '') {
            return [];
        }

        if (strpos($config, 'a:') === 0) {
            $result = @unserialize(
                $config,
                ['allowed_classes' => false]
            );

            return is_array($result) ? $result : [];
        }

        $result = json_decode($config, true);

        return is_array($result) ? $result : [];
    }

    /**
     * 检测主题是否存在
     *
     * @param string $theme
     * @return bool
     */
    public static function check($theme)
    {
        return self::getThemeDir($theme) !== false;
    }

    /**
     * HTML 转义
     *
     * @param mixed $value
     * @return string
     */
    private static function escape($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }

    /**
     * 输出前台主题选择器
     *
     * @return void
     */
    public static function renderSelector()
    {
        if (!self::canUseSelector()) {
            return;
        }

        $themes = self::getThemes();

        if (empty($themes)) {
            return;
        }

        $options = Helper::options();

        $currentTheme = (string) $options->theme;

        $previewTheme = Cookie::get(self::COOKIE_KEY);

        if (!is_string($previewTheme)) {
            $previewTheme = '';
        }

        $pluginUrl = rtrim(
            (string) $options->pluginUrl,
            '/'
        ) . '/ThemeDemo/assets';

        $cssUrl = $pluginUrl . '/preview.css';
        $jsUrl = $pluginUrl . '/preview.js';

        ?>
        <link rel="stylesheet" href="<?php echo self::escape($cssUrl); ?>">

        <div
            id="themedemo"
            class="themedemo"
            data-endpoint="<?php echo self::escape($options->requestUri); ?>"
        >
            <button
                type="button"
                class="themedemo-trigger"
                id="themedemo-trigger"
                aria-label="切换网站主题"
                aria-expanded="false"
                aria-controls="themedemo-panel"
            >
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
                    <path
                        d="M12 3a9 9 0 1 0 0 18h1.2a2.8 2.8 0 0 0 2.1-4.65c-.45-.52-.1-1.35.6-1.35H17a4 4 0 0 0 4-4c0-4.42-4.03-8-9-8Z"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                    <circle cx="7.5" cy="10" r="1" fill="currentColor"/>
                    <circle cx="11" cy="7" r="1" fill="currentColor"/>
                    <circle cx="15.5" cy="8" r="1" fill="currentColor"/>
                </svg>
            </button>

            <section
                class="themedemo-panel"
                id="themedemo-panel"
                aria-label="主题选择"
                hidden
            >
                <div class="themedemo-header">
                    <div>
                        <div class="themedemo-title">主题预览</div>
                        <div class="themedemo-subtitle">选择一个主题进行预览</div>
                    </div>

                    <button
                        type="button"
                        class="themedemo-close"
                        id="themedemo-close"
                        aria-label="关闭"
                    >
                        &times;
                    </button>
                </div>

                <div class="themedemo-current">
                    <span class="themedemo-current-label">当前主题</span>
                    <span class="themedemo-current-name">
                        <?php echo self::escape($previewTheme ?: $currentTheme); ?>
                    </span>
                </div>

                <div class="themedemo-list">
                    <?php foreach ($themes as $theme): ?>
                        <?php
                        $isActive = $previewTheme !== ''
                            ? $previewTheme === $theme
                            : $currentTheme === $theme;
                        ?>

                        <button
                            type="button"
                            class="themedemo-item<?php echo $isActive ? ' is-active' : ''; ?>"
                            data-theme="<?php echo self::escape($theme); ?>"
                        >
                            <span class="themedemo-item-name">
                                <?php echo self::escape($theme); ?>
                            </span>

                            <?php if ($isActive): ?>
                                <span class="themedemo-check">✓</span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <?php if ($previewTheme !== ''): ?>
                    <button
                        type="button"
                        class="themedemo-reset"
                        id="themedemo-reset"
                    >
                        退出主题预览
                    </button>
                <?php endif; ?>

                <div
                    class="themedemo-message"
                    id="themedemo-message"
                    aria-live="polite"
                ></div>
            </section>
        </div>

        <script src="<?php echo self::escape($jsUrl); ?>" defer></script>
        <?php
    }
}
