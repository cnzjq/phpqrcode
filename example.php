<?php
/**
 * 调用示例
 */

require_once __DIR__ . '/qrcode.php';

use qrcode\QRcode;

/**
 * ================================
 *  方法 1：生成二维码并保存为文件
 * ================================
 */
function methodSaveToFile()
{
    // 创建 QRcode 实例
    $qr = new QRcode([
        'value'      => 'https://github.com',
        'size'       => 400,
        'level'      => 'H',
        'padding'    => 10,
        'foreground' => '#000000',
        'background' => '#FFFFFF',
    ]);

    // 保存为文件
    $filePath = __DIR__ . '/qrcode_output.png';
    $qr->toImage($filePath);

    echo "<p style='color:green;'>✅ 二维码已保存到: {$filePath}</p>";
    echo "<img src='qrcode_output.png' width='200' alt='QR Code' /><br><br>";
}

/**
 * ================================
 *  方法 2：直接输出二维码到浏览器
 * ================================
 */
function methodOutputToBrowser()
{
    $qr = new QRcode([
        'value' => 'Hello, QR Code!',
        'size'  => 300,
        'level' => 'M',
    ]);

    // 直接输出图片到浏览器（设置响应头）
    $qr->toImage();
}

/**
 * ================================
 *  方法 3：生成 Base64 Data URI
 * ================================
 */
function methodDataUri()
{
    $qr = new QRcode([
        'value'      => 'Hello, Data URI!',
        'size'       => 300,
        'level'      => 'L',
        'foreground' => '#e43415',
        // 'background' => '#8eb1fd',
    ]);

    // 获取 Base64 编码的图片数据
    $dataUri = $qr->toDataURL();

    return $dataUri;
}

/**
 * ================================
 *  方法 4：生成带 Logo 的二维码
 * ================================
 */
function methodWithLogo()
{
    $qr = new QRcode([
        'value'    => 'https://www.example.com',
        'size'     => 400,
        'level'    => 'H',        // 使用高纠错级别，确保中间 Logo 不影响识别
        'logo'     => __DIR__ . '/logo.png',  // 请确保 logo.png 存在
        'logoSize' => 0.22,       // Logo 占二维码的比例（0.05 ~ 0.35）
    ]);

    $filePath = __DIR__ . '/qrcode_with_logo.png';
    $qr->toImage($filePath);

    echo "<p style='color:green;'>✅ 带 Logo 的二维码已保存到: {$filePath}</p>";
    echo "<img src='qrcode_with_logo.png' width='200' alt='QR Code with Logo' /><br><br>";
}

/* ============================================================
 *  运行示例
 * ============================================================ */

// 获取 URL 参数决定执行哪个方法
$method = $_GET['method'] ?? 'all';

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>PHP QR Code 生成示例</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; max-width: 900px; margin: 0 auto; }
        h1 { color: #333; }
        h2 { color: #555; border-bottom: 2px solid #eee; padding-bottom: 8px; }
        .method { background: #f9f9f9; padding: 15px; margin: 15px 0; border-radius: 8px; }
        pre { background: #222; color: #0f0; padding: 10px; overflow-x: auto; border-radius: 4px; }
        a { display: inline-block; margin: 5px 10px 5px 0; padding: 8px 16px; background: #007BFF; color: #fff; text-decoration: none; border-radius: 4px; }
        a:hover { background: #0056b3; }
        img { border: 1px solid #ddd; border-radius: 4px; margin-top: 10px; }
    </style>
</head>
<body>
    <h1>PHP QR Code 生成示例</h1>
    <p>点击下方链接查看不同的二维码生成方法：</p>
    <div>
        <a href="?method=1">方法1：保存为文件</a>
        <a href="?method=2">方法2：输出到浏览器</a>
        <a href="?method=3">方法3：Data URI</a>
        <a href="?method=4">方法4：带Logo</a>
        <a href="?method=all">全部展示</a>
    </div>

    <hr>

<?php
// 根据参数执行对应方法
switch ($method) {
    case '1':
        echo "<div class='method'>";
        echo "<h2>方法 1：保存为文件</h2>";
        echo "<p>将二维码生成后保存为 PNG 图片文件。</p>";
        methodSaveToFile();
        echo "<pre>\$qr->toImage('/path/to/file.png');</pre>";
        echo "</div>";
        break;

    case '2':
        // 直接输出图片，需要提前结束 HTML
        methodOutputToBrowser();
        exit;

    case '3':
        echo "<div class='method'>";
        echo "<h2>方法 3：生成 Base64 Data URI</h2>";
        echo "<p>将二维码编码为 Base64 Data URI，可直接嵌入 HTML 中使用。</p>";
        $dataUri = methodDataUri();
        echo "<img src='{$dataUri}' width='200' alt='QR Code Data URI' /><br><br>";
        echo "<pre>\$dataUri = \$qr->toDataURL();</pre>";
        echo "</div>";
        break;

    case '4':
        echo "<div class='method'>";
        echo "<h2>方法 4：带 Logo 的二维码</h2>";
        echo "<p>在二维码中心添加 Logo 图标（需要高纠错级别 H）。</p>";
        echo "<p style='color:#999;'>注意：请确保目录下存在 logo.png 文件。</p>";
        methodWithLogo();
        echo "<pre>\$qr = new QRcode(['logo' => 'logo.png', 'level' => 'H']);</pre>";
        echo "</div>";
        break;

    case 'all':
    default:
        // 方法 1
        echo "<div class='method'>";
        echo "<h2>方法 1：保存为文件</h2>";
        methodSaveToFile();
        echo "<pre>\$qr->toImage('/path/to/file.png');</pre>";
        echo "</div>";

        // 方法 3
        echo "<div class='method'>";
        echo "<h2>方法 3：生成 Base64 Data URI</h2>";
        $dataUri = methodDataUri();
        echo "<img src='{$dataUri}' width='200' alt='QR Code Data URI' /><br><br>";
        echo "<pre>\$dataUri = \$qr->toDataURL();</pre>";
        echo "</div>";

        // 方法 4
        echo "<div class='method'>";
        echo "<h2>方法 4：带 Logo 的二维码</h2>";
        echo "<p style='color:#999;'>注意：请确保目录下存在 logo.png 文件。</p>";
        methodWithLogo();
        echo "<pre>\$qr = new QRcode(['logo' => 'logo.png', 'level' => 'H']);</pre>";
        echo "</div>";
        break;
}
?>

</body>
</html>
