<?php

namespace TypechoPlugin\ThemeDemo;

use Typecho\Cookie;
use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Utils\Helper;
use Widget\Archive;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

/**
 * 模板预览
 *
 * @package ThemeDemo
 * @author shingchi
 * @version 2.0.0
 * @link https://github.com/typechor/ThemeDemo
 *
 * 使用方法：
 * URL 添加 ?theme=主题目录名 即可预览指定主题。
 * URL 添加 ?theme= 即可清除预览状态，恢复后台当前设置的正式主题。
 *
 * 无效主题名称不会影响当前预览状态。
 */
class Plugin implements PluginInterface
{
    /**
     * Cookie 名称
     */
    private const COOKIE_KEY = '__typecho_theme';

    /**
     * Cookie 有效期：24 小时
     */
    private const COOKIE_EXPIRE = 86400;

    /**
     * 激活插件
     */
    public static function activate()
    {
        Archive::pluginHandle()->handleInit = [__CLASS__, 'setTheme'];
    }

    /**
     * 禁用插件
     */
    public static function deactivate()
    {
        Cookie::delete(self::COOKIE_KEY);
    }

    /**
     * 插件配置
     */
    public static function config(Form $form)
    {
    }

    /**
     * 个人用户配置
     */
    public static function personalConfig(Form $form)
    {
    }

    /**
     * 设置预览主题
     *
     * @param Archive $widget
     * @return void
     */
    public static function setTheme($widget)
    {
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
            if (is_string($themeName) && self::check($themeName)) {
                Cookie::set(
                    self::COOKIE_KEY,
                    $themeName,
                    time() + self::COOKIE_EXPIRE
                );
            }

            /** 无效主题：保留原有预览状态 */
        }

        /** 获取当前预览主题 */
        $themeName = Cookie::get(self::COOKIE_KEY);

        if ($themeName === null || $themeName === '') {
            return;
        }

        /** 验证 Cookie 中的主题名称 */
        if (!is_string($themeName) || !self::check($themeName)) {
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
     * 优先读取已经保存的主题配置，
     * 再使用 themeConfig() 中的默认值补齐。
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

        /** 加载主题配置文件 */
        require_once $configFile;

        if (!function_exists('themeConfig')) {
            return;
        }

        /** 创建主题配置表单 */
        $form = new Form();

        themeConfig($form);

        /** 获取主题默认配置 */
        $defaultConfig = $form->getValues();

        if (!is_array($defaultConfig)) {
            return;
        }

        /** 读取已经保存的主题配置 */
        $storedConfig = $options->{'theme:' . $themeName} ?? '';

        $savedConfig = self::decodeThemeConfig($storedConfig);

        /** 合并默认配置与已保存配置 */
        $config = array_replace($defaultConfig, $savedConfig);

        /** 设置当前请求的主题配置 */
        $options->{'theme:' . $themeName} = serialize($config);

        /** 初始化主题配置项 */
        foreach ($config as $key => $value) {
            $options->{$key} = $value;
        }
    }

    /**
     * 解码主题配置
     *
     * @param mixed $config
     * @return array
     */
    private static function decodeThemeConfig($config)
    {
        if (!is_string($config) || $config === '') {
            return [];
        }

        /** 解码 PHP 序列化配置 */
        if (strpos($config, 'a:') === 0) {
            $result = @unserialize(
                $config,
                ['allowed_classes' => false]
            );

            return is_array($result) ? $result : [];
        }

        /** 兼容 JSON 配置 */
        $result = json_decode($config, true);

        return is_array($result) ? $result : [];
    }

    /**
     * 获取主题目录
     *
     * @param string $theme 主题名称
     * @return string|false
     */
    private static function getThemeDir($theme)
    {
        if (!is_string($theme) || $theme === '') {
            return false;
        }

        /** 限制主题目录名称，防止路径穿越 */
        if (!preg_match('/\A[a-zA-Z0-9_-][a-zA-Z0-9._-]*\z/', $theme)) {
            return false;
        }

        /** 获取主题根目录 */
        $themeRoot = realpath(
            __TYPECHO_ROOT_DIR__ . __TYPECHO_THEME_DIR__
        );

        if ($themeRoot === false) {
            return false;
        }

        /** 获取真实主题目录 */
        $themeDir = realpath(
            $themeRoot . DIRECTORY_SEPARATOR . $theme
        );

        if ($themeDir === false || !is_dir($themeDir)) {
            return false;
        }

        /** 确保主题目录位于主题根目录内 */
        $prefix = rtrim($themeRoot, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR;

        if (strpos($themeDir, $prefix) !== 0) {
            return false;
        }

        return $themeDir;
    }

    /**
     * 检测主题是否存在
     *
     * @param string $theme 主题名称
     * @return bool
     */
    public static function check($theme)
    {
        return self::getThemeDir($theme) !== false;
    }
}
