# PHP QR Code 生成器

> 一个纯 PHP 实现的二维码生成库，无需依赖第三方扩展，支持自定义样式和 Logo 嵌入。

## 特性

- **零依赖**：纯 PHP 实现，无需安装额外扩展（仅需 GD 库用于图片输出）
- **支持 Logo**：可在二维码中心嵌入 Logo 图标
- **高度可定制**：支持自定义大小、颜色、纠错级别、内边距等
- **多种输出方式**：支持保存为文件、直接输出到浏览器、生成 Base64 Data URI

## 环境要求

- PHP >= 7.0
- GD 库（用于图片输出）

## 使用方法

### 引入文件

```php
require_once 'qrcode.php';
use qrcode\QRcode;
```

### 方法 1：生成二维码并保存为文件

```php
$qr = new QRcode([
    'value'      => 'https://github.com',
    'size'       => 400,
    'level'      => 'H',
    'padding'    => 10,
    'foreground' => '#000000',
    'background' => '#FFFFFF',
]);

// 保存为 PNG 文件
$qr->toImage('output.png');
```

### 方法 2：直接输出到浏览器

```php
$qr = new QRcode([
    'value' => 'Hello, World!',
    'size'  => 300,
    'level' => 'M',
]);

// 直接输出图片（自动设置 Content-Type header）
$qr->toImage();
```

### 方法 3：生成 Base64 Data URI

```php
$qr = new QRcode([
    'value' => 'Hello, Data URI!',
    'size'  => 300,
]);

// 获取 Base64 编码的图片数据
$dataUri = $qr->toDataURL();
echo "<img src='{$dataUri}' />";
```

### 方法 4：生成带 Logo 的二维码

```php
$qr = new QRcode([
    'value'    => 'https://www.example.com',
    'size'     => 400,
    'level'    => 'H',              // 使用高纠错级别，确保 Logo 不影响识别
    'logo'     => 'logo.png',        // Logo 图片路径
    'logoSize' => 0.22,              // Logo 占二维码的比例（0.05 ~ 0.35）
]);

$qr->toImage('qrcode_with_logo.png');
```

## 构造函数参数

| 参数       | 类型              | 默认值    | 说明                                         |
| ---------- | ----------------- | --------- | -------------------------------------------- |
| `value`    | string            | `''`      | 二维码内容                                   |
| `size`     | int               | `200`     | 二维码图片大小（像素）                       |
| `level`    | string            | `'L'`     | 纠错级别：`L`、`M`、`Q`、`H`                |
| `padding`  | int               | `null`    | 内边距（像素），null 则自动计算              |
| `foreground` | string/array    | `[0,0,0]` | 前景色，支持 RGB 数组或 HEX 颜色字符串       |
| `background` | string/array    | `[255,255,255]` | 背景色，支持 RGB 数组或 HEX 颜色字符串  |
| `logo`     | string            | `null`    | Logo 图片路径                                |
| `logoSize` | float             | `0.22`    | Logo 大小比例（0.05 ~ 0.35）                 |

## 示例文件

运行 `example.php` 查看所有示例：

```bash
php -S localhost:8000
```

然后访问 `http://localhost:8000/example.php`

## 文件结构

```
.
├── qrcode.php    # 核心二维码生成类
├── example.php   # 示例文件
└── README.md     # 说明文档
```

## 作者

- **张俊强**
- 版本：1.0.0
