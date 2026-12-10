# ThemeDemo

Typecho 前台主题预览插件。

支持通过 URL 参数预览主题，也支持在网站前台使用右下角悬浮主题选择器切换主题。

## 功能

- URL 参数预览指定主题。
- Cookie 保存当前浏览器的预览主题。
- 退出预览后恢复网站后台设置的主题。
- 前台右下角悬浮主题选择器。
- 自动获取所有已安装主题。
- 支持管理员模式和公开模式。
- 支持自定义 Cookie 有效期。
- 支持没有 functions.php 的主题。
- 保留主题原有的 themeConfig() 配置初始化逻辑。
- 切换主题后刷新当前页面。

## 目录结构

```text
ThemeDemo/
├── Plugin.php
├── Action.php
├── assets/
│   ├── preview.css
│   └── preview.js
└── README.md
```

## 致谢

感谢 [兜兜](https://github.com/qqff01) 
