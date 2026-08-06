<?php
/*
  功能：PHP生成二维码，支持Logo图标
  作者：张俊强
  版本：1.0.0
*/
namespace qrcode;

class QRcode
{
    // ---- Instance Properties ----
    
    private $value = '';
    private $level = self::LEVEL_L;
    private $size = 200;
    private $padding = 10;
    private $foreground = [0, 0, 0];
    private $background = [255, 255, 255];
    private $logo = null;
    private $logoSize = 0.22;

    private $buffer = [];
    private $width = 0;
    private $version = 0;
    private $maskArr = [];
    private $dataBlock = 0;
    private $eccBlock = 0;
    private $neccBlock1 = 0;
    private $neccBlock2 = 0;
    private $ecc = [];
    private $stringBuffer = [];
    private $polynomial = [];
    private $badness = [];

    const LEVEL_L = 1;
    const LEVEL_M = 2;
    const LEVEL_Q = 3;
    const LEVEL_H = 4;

    // ---- Static Data Tables ----

    private static $EXPONENT = [
        0x01, 0x02, 0x04, 0x08, 0x10, 0x20, 0x40, 0x80, 0x1d, 0x3a, 0x74, 0xe8, 0xcd, 0x87, 0x13, 0x26,
        0x4c, 0x98, 0x2d, 0x5a, 0xb4, 0x75, 0xea, 0xc9, 0x8f, 0x03, 0x06, 0x0c, 0x18, 0x30, 0x60, 0xc0,
        0x9d, 0x27, 0x4e, 0x9c, 0x25, 0x4a, 0x94, 0x35, 0x6a, 0xd4, 0xb5, 0x77, 0xee, 0xc1, 0x9f, 0x23,
        0x46, 0x8c, 0x05, 0x0a, 0x14, 0x28, 0x50, 0xa0, 0x5d, 0xba, 0x69, 0xd2, 0xb9, 0x6f, 0xde, 0xa1,
        0x5f, 0xbe, 0x61, 0xc2, 0x99, 0x2f, 0x5e, 0xbc, 0x65, 0xca, 0x89, 0x0f, 0x1e, 0x3c, 0x78, 0xf0,
        0xfd, 0xe7, 0xd3, 0xbb, 0x6b, 0xd6, 0xb1, 0x7f, 0xfe, 0xe1, 0xdf, 0xa3, 0x5b, 0xb6, 0x71, 0xe2,
        0xd9, 0xaf, 0x43, 0x86, 0x11, 0x22, 0x44, 0x88, 0x0d, 0x1a, 0x34, 0x68, 0xd0, 0xbd, 0x67, 0xce,
        0x81, 0x1f, 0x3e, 0x7c, 0xf8, 0xed, 0xc7, 0x93, 0x3b, 0x76, 0xec, 0xc5, 0x97, 0x33, 0x66, 0xcc,
        0x85, 0x17, 0x2e, 0x5c, 0xb8, 0x6d, 0xda, 0xa9, 0x4f, 0x9e, 0x21, 0x42, 0x84, 0x15, 0x2a, 0x54,
        0xa8, 0x4d, 0x9a, 0x29, 0x52, 0xa4, 0x55, 0xaa, 0x49, 0x92, 0x39, 0x72, 0xe4, 0xd5, 0xb7, 0x73,
        0xe6, 0xd1, 0xbf, 0x63, 0xc6, 0x91, 0x3f, 0x7e, 0xfc, 0xe5, 0xd7, 0xb3, 0x7b, 0xf6, 0xf1, 0xff,
        0xe3, 0xdb, 0xab, 0x4b, 0x96, 0x31, 0x62, 0xc4, 0x95, 0x37, 0x6e, 0xdc, 0xa5, 0x57, 0xae, 0x41,
        0x82, 0x19, 0x32, 0x64, 0xc8, 0x8d, 0x07, 0x0e, 0x1c, 0x38, 0x70, 0xe0, 0xdd, 0xa7, 0x53, 0xa6,
        0x51, 0xa2, 0x59, 0xb2, 0x79, 0xf2, 0xf9, 0xef, 0xc3, 0x9b, 0x2b, 0x56, 0xac, 0x45, 0x8a, 0x09,
        0x12, 0x24, 0x48, 0x90, 0x3d, 0x7a, 0xf4, 0xf5, 0xf7, 0xf3, 0xfb, 0xeb, 0xcb, 0x8b, 0x0b, 0x16,
        0x2c, 0x58, 0xb0, 0x7d, 0xfa, 0xe9, 0xcf, 0x83, 0x1b, 0x36, 0x6c, 0xd8, 0xad, 0x47, 0x8e, 0x00,
    ];

    private static $LOG = [
        0xff, 0x00, 0x01, 0x19, 0x02, 0x32, 0x1a, 0xc6, 0x03, 0xdf, 0x33, 0xee, 0x1b, 0x68, 0xc7, 0x4b,
        0x04, 0x64, 0xe0, 0x0e, 0x34, 0x8d, 0xef, 0x81, 0x1c, 0xc1, 0x69, 0xf8, 0xc8, 0x08, 0x4c, 0x71,
        0x05, 0x8a, 0x65, 0x2f, 0xe1, 0x24, 0x0f, 0x21, 0x35, 0x93, 0x8e, 0xda, 0xf0, 0x12, 0x82, 0x45,
        0x1d, 0xb5, 0xc2, 0x7d, 0x6a, 0x27, 0xf9, 0xb9, 0xc9, 0x9a, 0x09, 0x78, 0x4d, 0xe4, 0x72, 0xa6,
        0x06, 0xbf, 0x8b, 0x62, 0x66, 0xdd, 0x30, 0xfd, 0xe2, 0x98, 0x25, 0xb3, 0x10, 0x91, 0x22, 0x88,
        0x36, 0xd0, 0x94, 0xce, 0x8f, 0x96, 0xdb, 0xbd, 0xf1, 0xd2, 0x13, 0x5c, 0x83, 0x38, 0x46, 0x40,
        0x1e, 0x42, 0xb6, 0xa3, 0xc3, 0x48, 0x7e, 0x6e, 0x6b, 0x3a, 0x28, 0x54, 0xfa, 0x85, 0xba, 0x3d,
        0xca, 0x5e, 0x9b, 0x9f, 0x0a, 0x15, 0x79, 0x2b, 0x4e, 0xd4, 0xe5, 0xac, 0x73, 0xf3, 0xa7, 0x57,
        0x07, 0x70, 0xc0, 0xf7, 0x8c, 0x80, 0x63, 0x0d, 0x67, 0x4a, 0xde, 0xed, 0x31, 0xc5, 0xfe, 0x18,
        0xe3, 0xa5, 0x99, 0x77, 0x26, 0xb8, 0xb4, 0x7c, 0x11, 0x44, 0x92, 0xd9, 0x23, 0x20, 0x89, 0x2e,
        0x37, 0x3f, 0xd1, 0x5b, 0x95, 0xbc, 0xcf, 0xcd, 0x90, 0x87, 0x97, 0xb2, 0xdc, 0xfc, 0xbe, 0x61,
        0xf2, 0x56, 0xd3, 0xab, 0x14, 0x2a, 0x5d, 0x9e, 0x84, 0x3c, 0x39, 0x53, 0x47, 0x6d, 0x41, 0xa2,
        0x1f, 0x2d, 0x43, 0xd8, 0xb7, 0x7b, 0xa4, 0x76, 0xc4, 0x17, 0x49, 0xec, 0x7f, 0x0c, 0x6f, 0xf6,
        0x6c, 0xa1, 0x3b, 0x52, 0x29, 0x9d, 0x55, 0xaa, 0xfb, 0x60, 0x86, 0xb1, 0xbb, 0xcc, 0x3e, 0x5a,
        0xcb, 0x59, 0x5f, 0xb0, 0x9c, 0xa9, 0xa0, 0x51, 0x0b, 0xf5, 0x16, 0xeb, 0x7a, 0x75, 0x2c, 0xd7,
        0x4f, 0xae, 0xd5, 0xe9, 0xe6, 0xe7, 0xad, 0xe8, 0x74, 0xd6, 0xf4, 0xea, 0xa8, 0x50, 0x58, 0xaf,
    ];

    // [neccBlock1, neccBlock2, dataBlock, eccBlock] * 4 levels * 40 versions
    private static $BLOCKS = [
        1, 0, 19, 7, 1, 0, 16, 10, 1, 0, 13, 13, 1, 0, 9, 17,
        1, 0, 34, 10, 1, 0, 28, 16, 1, 0, 22, 22, 1, 0, 16, 28,
        1, 0, 55, 15, 1, 0, 44, 26, 2, 0, 17, 18, 2, 0, 13, 22,
        1, 0, 80, 20, 2, 0, 32, 18, 2, 0, 24, 26, 4, 0, 9, 16,
        1, 0, 108, 26, 2, 0, 43, 24, 2, 2, 15, 18, 2, 2, 11, 22,
        2, 0, 68, 18, 4, 0, 27, 16, 4, 0, 19, 24, 4, 0, 15, 28,
        2, 0, 78, 20, 4, 0, 31, 18, 2, 4, 14, 18, 4, 1, 13, 26,
        2, 0, 97, 24, 2, 2, 38, 22, 4, 2, 18, 22, 4, 2, 14, 26,
        2, 0, 116, 30, 3, 2, 36, 22, 4, 4, 16, 20, 4, 4, 12, 24,
        2, 2, 68, 18, 4, 1, 43, 26, 6, 2, 19, 24, 6, 2, 15, 28,
        4, 0, 81, 20, 1, 4, 50, 30, 4, 4, 22, 28, 3, 8, 12, 24,
        2, 2, 92, 24, 6, 2, 36, 22, 4, 6, 20, 26, 7, 4, 14, 28,
        4, 0, 107, 26, 8, 1, 37, 22, 8, 4, 20, 24, 12, 4, 11, 22,
        3, 1, 115, 30, 4, 5, 40, 24, 11, 5, 16, 20, 11, 5, 12, 24,
        5, 1, 87, 22, 5, 5, 41, 24, 5, 7, 24, 30, 11, 7, 12, 24,
        5, 1, 98, 24, 7, 3, 45, 28, 15, 2, 19, 24, 3, 13, 15, 30,
        1, 5, 107, 28, 10, 1, 46, 28, 1, 15, 22, 28, 2, 17, 14, 28,
        5, 1, 120, 30, 9, 4, 43, 26, 17, 1, 22, 28, 2, 19, 14, 28,
        3, 4, 113, 28, 3, 11, 44, 26, 17, 4, 21, 26, 9, 16, 13, 26,
        3, 5, 107, 28, 3, 13, 41, 26, 15, 5, 24, 30, 15, 10, 15, 28,
        4, 4, 116, 28, 17, 0, 42, 26, 17, 6, 22, 28, 19, 6, 16, 30,
        2, 7, 111, 28, 17, 0, 46, 28, 7, 16, 24, 30, 34, 0, 13, 24,
        4, 5, 121, 30, 4, 14, 47, 28, 11, 14, 24, 30, 16, 14, 15, 30,
        6, 4, 117, 30, 6, 14, 45, 28, 11, 16, 24, 30, 30, 2, 16, 30,
        8, 4, 106, 26, 8, 13, 47, 28, 7, 22, 24, 30, 22, 13, 15, 30,
        10, 2, 114, 28, 19, 4, 46, 28, 28, 6, 22, 28, 33, 4, 16, 30,
        8, 4, 122, 30, 22, 3, 45, 28, 8, 26, 23, 30, 12, 28, 15, 30,
        3, 10, 117, 30, 3, 23, 45, 28, 4, 31, 24, 30, 11, 31, 15, 30,
        7, 7, 116, 30, 21, 7, 45, 28, 1, 37, 23, 30, 19, 26, 15, 30,
        5, 10, 115, 30, 19, 10, 47, 28, 15, 25, 24, 30, 23, 25, 15, 30,
        13, 3, 115, 30, 2, 29, 46, 28, 42, 1, 24, 30, 23, 28, 15, 30,
        17, 0, 115, 30, 10, 23, 46, 28, 10, 35, 24, 30, 19, 35, 15, 30,
        17, 1, 115, 30, 14, 21, 46, 28, 29, 19, 24, 30, 11, 46, 15, 30,
        13, 6, 115, 30, 14, 23, 46, 28, 44, 7, 24, 30, 59, 1, 16, 30,
        12, 7, 121, 30, 12, 26, 47, 28, 39, 14, 24, 30, 22, 41, 15, 30,
        6, 14, 121, 30, 6, 34, 47, 28, 46, 10, 24, 30, 2, 64, 15, 30,
        17, 4, 122, 30, 29, 14, 46, 28, 49, 10, 24, 30, 24, 46, 15, 30,
        4, 18, 122, 30, 13, 32, 46, 28, 48, 14, 24, 30, 42, 32, 15, 30,
        20, 4, 117, 30, 40, 7, 47, 28, 43, 22, 24, 30, 10, 67, 15, 30,
        19, 6, 118, 30, 18, 31, 47, 28, 34, 34, 24, 30, 20, 61, 15, 30,
    ];

    private static $FINAL_FORMAT = [
        0x77c4, 0x72f3, 0x7daa, 0x789d, 0x662f, 0x6318, 0x6c41, 0x6976,
        0x5412, 0x5125, 0x5e7c, 0x5b4b, 0x45f9, 0x40ce, 0x4f97, 0x4aa0,
        0x355f, 0x3068, 0x3f31, 0x3a06, 0x24b4, 0x2183, 0x2eda, 0x2bed,
        0x1689, 0x13be, 0x1ce7, 0x19d0, 0x0762, 0x0255, 0x0d0c, 0x083b,
    ];

    private static $ALIGNMENT_BLOCK = [
        0, 11, 15, 19, 23, 27, 31,
        16, 18, 20, 22, 24, 26, 28, 20, 22, 24, 24, 26, 28, 28, 22, 24, 24,
        26, 26, 28, 28, 24, 24, 26, 26, 26, 28, 28, 24, 26, 26, 26, 28, 28,
    ];

    private static $VERSION_BLOCK = [
        0xc94, 0x5bc, 0xa99, 0x4d3, 0xbf6, 0x762, 0x847, 0x60d, 0x928, 0xb78, 0x45d, 0xa17, 0x532,
        0x9a6, 0x683, 0x8c9, 0x7ec, 0xec4, 0x1e1, 0xfab, 0x08e, 0xc1a, 0x33f, 0xd75, 0x250, 0x9d5,
        0x6f0, 0x8ba, 0x79f, 0xb0b, 0x42e, 0xa64, 0x541, 0xc69,
    ];

    // ---- Public API ----

    /**
     * @param array $options ['value','level','size','padding']
     */
    public function __construct(array $options = [])
    {
        if (isset($options['value'])) {
            $this->value = (string) $options['value'];
        }

        if (isset($options['size'])) {
            $this->size = max(1, (int) $options['size']);
        }

        if (isset($options['padding'])) {
            $this->padding = max(0, (int) $options['padding']);
        }

        if (isset($options['foreground'])) {
            $this->foreground = $this->parseColor($options['foreground']);
        }
        if (isset($options['background'])) {
            $this->background = $this->parseColor($options['background']);
        }
        if (isset($options['logo'])) {
            $this->logo = $options['logo'];
        }
        if (isset($options['logoSize'])) {
            $this->logoSize = max(0.05, min(0.35, (float) $options['logoSize']));
        }
        if (isset($options['level'])) {
            $map = ['L' => self::LEVEL_L, 'M' => self::LEVEL_M, 'Q' => self::LEVEL_Q, 'H' => self::LEVEL_H];
            $level = strtoupper($options['level']);
            $this->level = isset($map[$level]) ? $map[$level] : self::LEVEL_L;
        }

        $this->build();
    }

    /** @return int */
    public function getWidth()
    {return $this->width;}

    /** @return int */
    public function getVersion()
    {return $this->version;}

    /** Set value and rebuild */
    public function setValue($value)
    {
        $this->value = (string) $value;
        $this->build();
        return $this;
    }

    /** Rebuild the QR code */
    public function build()
    {
        $this->initFrame();
        return $this;
    }

    /** Get the QR matrix as 2D array of 0/1 */
    public function getMatrix()
    {
        $matrix = [];
        for ($y = 0; $y < $this->width; $y++) {
            $row = [];
            for ($x = 0; $x < $this->width; $x++) {
                $row[] = (int) ($this->buffer[$x + ($this->width * $y)] ?? 0);
            }
            $matrix[] = $row;
        }
        return $matrix;
    }

    /** Output QR code as PNG to browser or file */
    public function toImage($path = null)
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('GD library is not available');
        }

        $moduleSize = $this->getModuleSize();
        $offset = $this->getOffset();
        $totalSize = $this->size;

        $img = imagecreatetruecolor($totalSize, $totalSize);

        // Allocate colors
        $bg = imagecolorallocate($img, $this->background[0], $this->background[1], $this->background[2]);
        $fg = imagecolorallocate($img, $this->foreground[0], $this->foreground[1], $this->foreground[2]);

        imagefilledrectangle($img, 0, 0, $totalSize, $totalSize, $bg);

        for ($y = 0; $y < $this->width; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                if ($this->buffer[$x + ($this->width * $y)]) {
                    imagefilledrectangle(
                        $img,
                        (int) ($moduleSize * $x + $offset),
                        (int) ($moduleSize * $y + $offset),
                        (int) ($moduleSize * ($x + 1) + $offset - 1),
                        (int) ($moduleSize * ($y + 1) + $offset - 1),
                        $fg
                    );
                }
            }
        }

        $this->drawLogo($img);

        if ($path !== null) {
            imagepng($img, $path);
            return true;
        }
        ob_end_clean();
        header('Content-Type: image/png');
        imagepng($img);
    }

    /** Return data URI for the QR code image */
    public function toDataURL($mime = 'image/png')
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new \RuntimeException('GD library is not available');
        }

        $moduleSize = $this->getModuleSize();
        $offset = $this->getOffset();
        $totalSize = $this->size;

        $img = imagecreatetruecolor($totalSize, $totalSize);

        $bg = imagecolorallocate($img, $this->background[0], $this->background[1], $this->background[2]);
        $fg = imagecolorallocate($img, $this->foreground[0], $this->foreground[1], $this->foreground[2]);

        imagefilledrectangle($img, 0, 0, $totalSize, $totalSize, $bg);

        for ($y = 0; $y < $this->width; $y++) {
            for ($x = 0; $x < $this->width; $x++) {
                if ($this->buffer[$x + ($this->width * $y)]) {
                    imagefilledrectangle(
                        $img,
                        (int) ($moduleSize * $x + $offset),
                        (int) ($moduleSize * $y + $offset),
                        (int) ($moduleSize * ($x + 1) + $offset - 1),
                        (int) ($moduleSize * ($y + 1) + $offset - 1),
                        $fg
                    );
                }
            }
        }

        $this->drawLogo($img);

        ob_start();
        imagepng($img);
        $data = ob_get_clean();

        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    /** Render as HTML table (for debugging) */
    public function toHtml()
    {
        $html = '<table style="border-collapse:collapse;width:' . $this->size . 'px;height:' . $this->size . 'px">';
        for ($y = 0; $y < $this->width; $y++) {
            $html .= '<tr>';
            for ($x = 0; $x < $this->width; $x++) {
                $color = $this->buffer[$x + ($this->width * $y)] ? '#000' : '#fff';
                $html .= '<td style="background:' . $color . '"></td>';
            }
            $html .= '</tr>';
        }
        $html .= '</table>';
        return $html;
    }

    // ---- Private: Logo Overlay ----

    private function drawLogo($img)
    {
        if (! $this->logo || ! file_exists($this->logo)) {
            return;
        }

        $logoInfo = @getimagesize($this->logo);
        if (! $logoInfo) {
            return;
        }

        switch ($logoInfo[2]) {
            case IMAGETYPE_PNG: $logoImg = imagecreatefrompng($this->logo);
                break;
            case IMAGETYPE_JPEG: $logoImg = imagecreatefromjpeg($this->logo);
                break;
            case IMAGETYPE_GIF: $logoImg = imagecreatefromgif($this->logo);
                break;
            default: return;
        }

        if (! $logoImg) {
            return;
        }

        // Calculate display size (based on QR code area, excluding padding)
        $qrArea = $this->size - ($this->padding * 2);
        $logoPx = max(24, (int) ($qrArea * $this->logoSize));

        // Center position
        $dstX = (int) (($this->size - $logoPx) / 2);
        $dstY = (int) (($this->size - $logoPx) / 2);

        // Background padding around logo (2-4px to keep QR border clean)
        $border = max(2, (int) ($logoPx * 0.04));
        $bgColor = imagecolorallocate($img, $this->background[0], $this->background[1], $this->background[2]);
        imagefilledrectangle($img,
            $dstX - $border, $dstY - $border,
            $dstX + $logoPx + $border - 1, $dstY + $logoPx + $border - 1,
            $bgColor);

        // Enable alpha for PNG with transparency
        imagealphablending($logoImg, true);
        imagesavealpha($logoImg, true);

        // Resize and composite logo onto QR code
        imagecopyresampled($img, $logoImg, $dstX, $dstY, 0, 0, $logoPx, $logoPx, imagesx($logoImg), imagesy($logoImg));
    }

    // ---- Private: Core Frame Generation ----

    private function initFrame()
    {
        $valueLength = strlen($this->value);
        $this->badness = [];
        $this->polynomial = [];
        $this->version = 0;
        $this->stringBuffer = [];

        // Determine version
        while ($this->version < 40) {
            $this->version++;
            $index = (($this->level - 1) * 4) + (($this->version - 1) * 16);

            $neccBlock1 = self::$BLOCKS[$index++];
            $neccBlock2 = self::$BLOCKS[$index++];
            $dataBlock = self::$BLOCKS[$index++];
            $eccBlock = self::$BLOCKS[$index];

            $capacity = ($dataBlock * ($neccBlock1 + $neccBlock2)) + $neccBlock2 - 3 + ($this->version <= 9 ? 1 : 0);

            if ($valueLength <= $capacity) {
                break;
            }
        }

        $this->dataBlock = $dataBlock;
        $this->eccBlock = $eccBlock;
        $this->neccBlock1 = $neccBlock1;
        $this->neccBlock2 = $neccBlock2;

        $this->width = 17 + (4 * $this->version);
        $totalCells = $this->width * $this->width;

        // Initialize arrays
        $this->buffer = array_fill(0, $totalCells, 0);
        $this->ecc = array_fill(0, $dataBlock + (($dataBlock + $eccBlock) * ($neccBlock1 + $neccBlock2)) + $neccBlock2, 0);
        $this->maskArr = array_fill(0, (int) (($this->width * ($this->width + 1) + 1) / 2), 0);

        $this->insertFinders();
        $this->insertAlignments();

        // Single foreground cell
        $this->buffer[8 + ($this->width * ($this->width - 8))] = 1;

        $this->insertTimingGap();
        $this->reverseMask();
        $this->insertTimingRowAndColumn();
        $this->insertVersion();
        $this->syncMask();
        $this->convertBitStream($valueLength);
        $this->calculatePolynomial();
        $this->appendEccToData();
        $this->interleaveBlocks();
        $this->pack();
        $this->finish();
    }

    // ---- Private: Pattern Placement ----

    private function insertFinders()
    {
        $buffer = &$this->buffer;
        $width = $this->width;

        for ($i = 0; $i < 3; $i++) {
            $j = 0;
            $y = 0;

            if ($i === 1) {
                $j = $width - 7;
            }

            if ($i === 2) {
                $y = $width - 7;
            }

            $buffer[$y + 3 + ($width * ($j + 3))] = 1;

            for ($x = 0; $x < 6; $x++) {
                $buffer[$y + $x + ($width * $j)] = 1;
                $buffer[$y + ($width * ($j + $x + 1))] = 1;
                $buffer[$y + 6 + ($width * ($j + $x))] = 1;
                $buffer[$y + $x + 1 + ($width * ($j + 6))] = 1;
            }

            for ($x = 1; $x < 5; $x++) {
                $this->setMask($y + $x, $j + 1);
                $this->setMask($y + 1, $j + $x + 1);
                $this->setMask($y + 5, $j + $x);
                $this->setMask($y + $x + 1, $j + 5);
            }

            for ($x = 2; $x < 4; $x++) {
                $buffer[$y + $x + ($width * ($j + 2))] = 1;
                $buffer[$y + 2 + ($width * ($j + $x + 1))] = 1;
                $buffer[$y + 4 + ($width * ($j + $x))] = 1;
                $buffer[$y + $x + 1 + ($width * ($j + 4))] = 1;
            }
        }
    }

    private function insertAlignments()
    {
        if ($this->version <= 1) {
            return;
        }

        $i = self::$ALIGNMENT_BLOCK[$this->version];
        $width = $this->width;
        $y = $width - 7;

        for (;;) {
            $x = $width - 7;
            while ($x > $i - 3) {
                $this->addAlignment($x, $y);
                if ($x < $i) {
                    break;
                }

                $x -= $i;
            }
            if ($y <= $i + 9) {
                break;
            }

            $y -= $i;
            $this->addAlignment(6, $y);
            $this->addAlignment($y, 6);
        }
    }

    private function addAlignment($x, $y)
    {
        $buffer = &$this->buffer;
        $width = $this->width;

        $buffer[$x + ($width * $y)] = 1;

        for ($i = -2; $i < 2; $i++) {
            $buffer[$x + $i + ($width * ($y - 2))] = 1;
            $buffer[$x - 2 + ($width * ($y + $i + 1))] = 1;
            $buffer[$x + 2 + ($width * ($y + $i))] = 1;
            $buffer[$x + $i + 1 + ($width * ($y + 2))] = 1;
        }

        for ($i = 0; $i < 2; $i++) {
            $this->setMask($x - 1, $y + $i);
            $this->setMask($x + 1, $y - $i);
            $this->setMask($x - $i, $y - 1);
            $this->setMask($x + $i, $y + 1);
        }
    }

    private function insertTimingGap()
    {
        $width = $this->width;

        for ($y = 0; $y < 7; $y++) {
            $this->setMask(7, $y);
            $this->setMask($width - 8, $y);
            $this->setMask(7, $y + $width - 7);
        }
        for ($x = 0; $x < 8; $x++) {
            $this->setMask($x, 7);
            $this->setMask($x + $width - 8, 7);
            $this->setMask($x, $width - 8);
        }
    }

    private function insertTimingRowAndColumn()
    {
        $buffer = &$this->buffer;
        $width = $this->width;

        for ($x = 0; $x < $width - 14; $x++) {
            if ($x & 1) {
                $this->setMask(8 + $x, 6);
                $this->setMask(6, 8 + $x);
            } else {
                $buffer[8 + $x + ($width * 6)] = 1;
                $buffer[6 + ($width * (8 + $x))] = 1;
            }
        }
    }

    private function insertVersion()
    {
        if ($this->version <= 6) {
            return;
        }

        $buffer = &$this->buffer;
        $version = $this->version;
        $width = $this->width;

        $i = self::$VERSION_BLOCK[$version - 7];
        $j = 17;

        for ($x = 0; $x < 6; $x++) {
            for ($y = 0; $y < 3; $y++, $j--) {
                if (1 & ($j > 11 ? $version >> ($j - 12) : $i >> $j)) {
                    $buffer[5 - $x + ($width * (2 - $y + $width - 11))] = 1;
                    $buffer[2 - $y + $width - 11 + ($width * (5 - $x))] = 1;
                } else {
                    $this->setMask(5 - $x, 2 - $y + $width - 11);
                    $this->setMask(2 - $y + $width - 11, 5 - $x);
                }
            }
        }
    }

    // ---- Private: Mask Management ----

    private function reverseMask()
    {
        $width = $this->width;

        for ($x = 0; $x < 9; $x++) {
            $this->setMask($x, 8);
        }
        for ($x = 0; $x < 8; $x++) {
            $this->setMask($x + $width - 8, 8);
            $this->setMask(8, $x);
        }
        for ($y = 0; $y < 7; $y++) {
            $this->setMask(8, $y + $width - 7);
        }
    }

    private function syncMask()
    {
        $width = $this->width;

        for ($y = 0; $y < $width; $y++) {
            for ($x = 0; $x <= $y; $x++) {
                if ($this->buffer[$x + ($width * $y)]) {
                    $this->setMask($x, $y);
                }
            }
        }
    }

    private function setMask($x, $y)
    {
        $this->maskArr[self::getMaskBit($x, $y)] = 1;
    }

    private function isMasked($x, $y)
    {
        return ($this->maskArr[self::getMaskBit($x, $y)] ?? 0) === 1;
    }

    private static function getMaskBit($x, $y)
    {
        if ($x > $y) {
            $t = $x;
            $x = $y;
            $y = $t;
        }
        $bit = $y;
        $bit += $y * $y;
        $bit >>= 1;
        $bit += $x;
        return $bit;
    }

    // ---- Private: Data Encoding ----

    private function convertBitStream($length)
    {
        $version = $this->version;

        // Convert string to byte values
        for ($i = 0; $i < $length; $i++) {
            $this->ecc[$i] = ord($this->value[$i]);
        }

        $this->stringBuffer = $this->ecc;
        $maxLength = $this->calculateMaxLength();

        if ($length >= $maxLength - 2) {
            $length = $maxLength - 2;
            if ($version > 9) {
                $length--;
            }

        }

        $index = $length;

        if ($version > 9) {
            $this->stringBuffer[$index + 2] = 0;
            $this->stringBuffer[$index + 3] = 0;

            while ($index--) {
                $bit = $this->stringBuffer[$index];
                $this->stringBuffer[$index + 3] |= 255 & ($bit << 4);
                $this->stringBuffer[$index + 2] = $bit >> 4;
            }

            $this->stringBuffer[2] |= 255 & ($length << 4);
            $this->stringBuffer[1] = $length >> 4;
            $this->stringBuffer[0] = 0x40 | ($length >> 12);
        } else {
            $this->stringBuffer[$index + 1] = 0;
            $this->stringBuffer[$index + 2] = 0;

            while ($index--) {
                $bit = $this->stringBuffer[$index];
                $this->stringBuffer[$index + 2] |= 255 & ($bit << 4);
                $this->stringBuffer[$index + 1] = $bit >> 4;
            }

            $this->stringBuffer[1] |= 255 & ($length << 4);
            $this->stringBuffer[0] = 0x40 | ($length >> 4);
        }

        // Fill remaining with pad pattern
        $index = $length + 3 - ($version < 10 ? 1 : 0);

        while ($index < $maxLength) {
            $this->stringBuffer[$index++] = 0xec;
            $this->stringBuffer[$index++] = 0x11;
        }
    }

    private function calculateMaxLength()
    {
        return ($this->dataBlock * ($this->neccBlock1 + $this->neccBlock2)) + $this->neccBlock2;
    }

    // ---- Private: Error Correction ----

    private function calculatePolynomial()
    {
        $eccBlock = $this->eccBlock;
        $polynomial = &$this->polynomial;

        $polynomial[0] = 1;

        for ($i = 0; $i < $eccBlock; $i++) {
            $polynomial[$i + 1] = 1;

            for ($j = $i; $j > 0; $j--) {
                if ($polynomial[$j]) {
                    $polynomial[$j] = $polynomial[$j - 1] ^
                    self::$EXPONENT[self::modN(self::$LOG[$polynomial[$j]] + $i)];
                } else {
                    $polynomial[$j] = $polynomial[$j - 1];
                }
            }

            $polynomial[0] = self::$EXPONENT[self::modN(self::$LOG[$polynomial[0]] + $i)];
        }

        // Convert to log form
        for ($i = 0; $i <= $eccBlock; $i++) {
            $polynomial[$i] = self::$LOG[$polynomial[$i]];
        }
    }

    private function appendEccToData()
    {
        $data = 0;
        $dataBlock = $this->dataBlock;
        $ecc = $this->calculateMaxLength();
        $eccBlock = $this->eccBlock;

        for ($i = 0; $i < $this->neccBlock1; $i++) {
            $this->appendData($data, $dataBlock, $ecc, $eccBlock);
            $data += $dataBlock;
            $ecc += $eccBlock;
        }

        for ($i = 0; $i < $this->neccBlock2; $i++) {
            $this->appendData($data, $dataBlock + 1, $ecc, $eccBlock);
            $data += $dataBlock + 1;
            $ecc += $eccBlock;
        }
    }

    private function appendData($data, $dataLength, $ecc, $eccLength)
    {
        $polynomial = $this->polynomial;
        $stringBuffer = &$this->stringBuffer;

        for ($i = 0; $i < $eccLength; $i++) {
            $stringBuffer[$ecc + $i] = 0;
        }

        for ($i = 0; $i < $dataLength; $i++) {
            $bit = self::$LOG[$stringBuffer[$data + $i] ^ $stringBuffer[$ecc]];

            if ($bit !== 255) {
                for ($j = 1; $j < $eccLength; $j++) {
                    $stringBuffer[$ecc + $j - 1] = $stringBuffer[$ecc + $j] ^
                    self::$EXPONENT[self::modN($bit + $polynomial[$eccLength - $j])];
                }
            } else {
                for ($j = $ecc; $j < $ecc + $eccLength; $j++) {
                    $stringBuffer[$j] = $stringBuffer[$j + 1];
                }
            }

            $stringBuffer[$ecc + $eccLength - 1] = ($bit === 255)
                ? 0
                : self::$EXPONENT[self::modN($bit + $polynomial[0])];
        }
    }

    private function interleaveBlocks()
    {
        $dataBlock = $this->dataBlock;
        $ecc = $this->ecc;
        $eccBlock = $this->eccBlock;
        $k = 0;
        $maxLength = $this->calculateMaxLength();
        $neccBlock1 = $this->neccBlock1;
        $neccBlock2 = $this->neccBlock2;
        $stringBuffer = $this->stringBuffer;

        for ($i = 0; $i < $dataBlock; $i++) {
            for ($j = 0; $j < $neccBlock1; $j++) {
                $ecc[$k++] = $stringBuffer[$i + ($j * $dataBlock)];
            }
            for ($j = 0; $j < $neccBlock2; $j++) {
                $ecc[$k++] = $stringBuffer[($neccBlock1 * $dataBlock) + $i + ($j * ($dataBlock + 1))];
            }
        }

        for ($j = 0; $j < $neccBlock2; $j++) {
            $ecc[$k++] = $stringBuffer[($neccBlock1 * $dataBlock) + $i + ($j * ($dataBlock + 1))];
        }

        for ($i = 0; $i < $eccBlock; $i++) {
            for ($j = 0; $j < $neccBlock1 + $neccBlock2; $j++) {
                $ecc[$k++] = $stringBuffer[$maxLength + $i + ($j * $eccBlock)];
            }
        }

        $this->stringBuffer = $ecc;
    }

    // ---- Private: Pack Data into QR Matrix ----

    private function pack()
    {
        $k = 1;
        $v = 1;
        $width = $this->width;
        $x = $width - 1;
        $y = $width - 1;

        $length = (($this->dataBlock + $this->eccBlock) * ($this->neccBlock1 + $this->neccBlock2)) + $this->neccBlock2;

        for ($i = 0; $i < $length; $i++) {
            $bit = $this->stringBuffer[$i];

            for ($j = 0; $j < 8; $j++) {
                if (0x80 & $bit) {
                    $this->buffer[$x + ($width * $y)] = 1;
                }
                $bit <<= 1;

                // Find next available position
                do {
                    if ($v) {
                        $x--;
                    } else {
                        $x++;
                        if ($k) {
                            if ($y !== 0) {
                                $y--;
                            } else {
                                $x -= 2;
                                $k = ! $k;
                                if ($x === 6) {
                                    $x--;
                                    $y = 9;
                                }
                            }
                        } elseif ($y !== $width - 1) {
                            $y++;
                        } else {
                            $x -= 2;
                            $k = ! $k;
                            if ($x === 6) {
                                $x--;
                                $y -= 8;
                            }
                        }
                    }
                    $v = ! $v;
                } while ($this->isMasked($x, $y));
            }
        }
    }

    // ---- Private: Mask Evaluation & Finalization ----

    private function finish()
    {
        $this->stringBuffer = $this->buffer; // Save pre-mask copy

        $bit = 0;
        $mask = 30000;

        for ($i = 0; $i < 8; $i++) {
            $this->applyMask($i);
            $currentMask = $this->checkBadness();

            if ($currentMask < $mask) {
                $mask = $currentMask;
                $bit = $i;
            }

            if ($bit === 7) {
                break;
            }

            $this->buffer = $this->stringBuffer; // restore from saved copy
        }

        if ($bit !== $i) {
            $this->applyMask($bit);
        }

        // Apply final format bits
        $mask = self::$FINAL_FORMAT[$bit + (($this->level - 1) << 3)];
        $buffer = &$this->buffer;
        $width = $this->width;

        // Low byte
        for ($i = 0; $i < 8; $i++) {
            if ($mask & 1) {
                $buffer[$width - 1 - $i + ($width * 8)] = 1;
                if ($i < 6) {
                    $buffer[8 + ($width * $i)] = 1;
                } else {
                    $buffer[8 + ($width * ($i + 1))] = 1;
                }
            }
            $mask >>= 1;
        }

        // High byte
        for ($i = 0; $i < 7; $i++) {
            if ($mask & 1) {
                $buffer[8 + ($width * ($width - 7 + $i))] = 1;
                if ($i) {
                    $buffer[6 - $i + ($width * 8)] = 1;
                } else {
                    $buffer[7 + ($width * 8)] = 1;
                }
            }
            $mask >>= 1;
        }
    }

    private function applyMask($mask)
    {
        $buffer = &$this->buffer;
        $width = $this->width;

        switch ($mask) {
            case 0:
                for ($y = 0; $y < $width; $y++) {
                    for ($x = 0; $x < $width; $x++) {
                        if (! (($x + $y) & 1) && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 1:
                for ($y = 0; $y < $width; $y++) {
                    for ($x = 0; $x < $width; $x++) {
                        if (! ($y & 1) && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 2:
                for ($y = 0; $y < $width; $y++) {
                    for ($r3x = 0, $x = 0; $x < $width; $x++, $r3x++) {
                        if ($r3x === 3) {
                            $r3x = 0;
                        }

                        if (! $r3x && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 3:
                for ($r3y = 0, $y = 0; $y < $width; $y++, $r3y++) {
                    if ($r3y === 3) {
                        $r3y = 0;
                    }

                    for ($r3x = $r3y, $x = 0; $x < $width; $x++, $r3x++) {
                        if ($r3x === 3) {
                            $r3x = 0;
                        }

                        if (! $r3x && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 4:
                for ($y = 0; $y < $width; $y++) {
                    for ($r3x = 0, $r3y = ($y >> 1) & 1, $x = 0; $x < $width; $x++, $r3x++) {
                        if ($r3x === 3) {
                            $r3x = 0;
                            $r3y = ! $r3y;
                        }
                        if (! $r3y && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 5:
                for ($r3y = 0, $y = 0; $y < $width; $y++, $r3y++) {
                    if ($r3y === 3) {
                        $r3y = 0;
                    }

                    for ($r3x = 0, $x = 0; $x < $width; $x++, $r3x++) {
                        if ($r3x === 3) {
                            $r3x = 0;
                        }

                        if (! (($x & $y & 1) + (int) (! (! $r3x | ! $r3y))) && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 6:
                for ($r3y = 0, $y = 0; $y < $width; $y++, $r3y++) {
                    if ($r3y === 3) {
                        $r3y = 0;
                    }

                    for ($r3x = 0, $x = 0; $x < $width; $x++, $r3x++) {
                        if ($r3x === 3) {
                            $r3x = 0;
                        }

                        if (! ((($x & $y & 1) + (($r3x && $r3x === $r3y ? 1 : 0))) & 1) && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
            case 7:
                for ($r3y = 0, $y = 0; $y < $width; $y++, $r3y++) {
                    if ($r3y === 3) {
                        $r3y = 0;
                    }

                    for ($r3x = 0, $x = 0; $x < $width; $x++, $r3x++) {
                        if ($r3x === 3) {
                            $r3x = 0;
                        }

                        if (! (((($r3x && $r3x === $r3y) ? 1 : 0) + (($x + $y) & 1)) & 1) && ! $this->isMasked($x, $y)) {
                            $buffer[$x + ($y * $width)] ^= 1;
                        }
                    }
                }
                break;
        }
    }

    private function checkBadness()
    {
        $bad = 0;
        $badness = &$this->badness;
        $buffer = $this->buffer;
        $width = $this->width;

        // Blocks of same colour (2x2)
        for ($y = 0; $y < $width - 1; $y++) {
            for ($x = 0; $x < $width - 1; $x++) {
                $v1 = $buffer[$x + ($width * $y)];
                $v2 = $buffer[$x + 1 + ($width * $y)];
                $v3 = $buffer[$x + ($width * ($y + 1))];
                $v4 = $buffer[$x + 1 + ($width * ($y + 1))];

                if (($v1 && $v2 && $v3 && $v4) || ! ($v1 || $v2 || $v3 || $v4)) {
                    $bad += 3; // N2
                }
            }
        }

        $bw = 0;

        // X runs
        for ($y = 0; $y < $width; $y++) {
            $h = 0;
            $badness[0] = 0;
            $b = 0;

            for ($x = 0; $x < $width; $x++) {
                $b1 = $buffer[$x + ($width * $y)];

                if ($b === $b1) {
                    $badness[$h]++;
                } else {
                    $badness[++$h] = 1;
                }
                $b = $b1;
                $bw += $b ? 1 : -1;
            }

            $bad += $this->getBadness($h);
        }

        if ($bw < 0) {
            $bw = -$bw;
        }

        $count = 0;
        $big = $bw;
        $big += $big << 2;
        $big <<= 1;

        while ($big > $width * $width) {
            $big -= $width * $width;
            $count++;
        }

        $bad += $count * 10; // N4

        // Y runs
        for ($x = 0; $x < $width; $x++) {
            $h = 0;
            $badness[0] = 0;
            $b = 0;

            for ($y = 0; $y < $width; $y++) {
                $b1 = $buffer[$x + ($width * $y)];

                if ($b === $b1) {
                    $badness[$h]++;
                } else {
                    $badness[++$h] = 1;
                }
                $b = $b1;
            }

            $bad += $this->getBadness($h);
        }

        return $bad;
    }

    private function getBadness($length)
    {
        $badRuns = 0;
        $badness = $this->badness;

        for ($i = 0; $i <= $length; $i++) {
            if (($badness[$i] ?? 0) >= 5) {
                $badRuns += 3 + $badness[$i] - 5; // N1
            }
        }

        // FBFFFBF pattern
        for ($i = 3; $i < $length - 1; $i += 2) {
            $bi2 = $badness[$i - 2] ?? 0;
            $bi1 = $badness[$i - 1] ?? 0;
            $bi = $badness[$i] ?? 0;
            $bp1 = $badness[$i + 1] ?? 0;
            $bp2 = $badness[$i + 2] ?? 0;
            $bm3 = $badness[$i - 3] ?? 0;
            $bp3 = $badness[$i + 3] ?? 0;

            if ($bi2 === $bp2 &&
                $bp2 === $bi1 &&
                $bi1 === $bp1 &&
                $bi1 * 3 === $bi &&
                ($bm3 === 0 || $i + 3 > $length ||
                    $bm3 * 3 >= $bi * 4 ||
                    $bp3 * 3 >= $bi * 4)) {
                $badRuns += 40; // N3
            }
        }

        return $badRuns;
    }

    // ---- Private: Helpers ----

    private static function modN($x)
    {
        while ($x >= 255) {
            $x -= 255;
            $x = ($x >> 8) + ($x & 255);
        }
        return $x;
    }

    private function getModuleSize()
    {
        $pixels = (int) (($this->size - ($this->padding * 2)) / $this->width);
        return max(1, $pixels);
    }

    private function getOffset()
    {
        $moduleSize = $this->getModuleSize();
        $offset = (int) (($this->size - ($moduleSize * $this->width)) / 2);
        return max(0, $offset);
    }

    private function parseColor($color)
    {
        if (is_array($color) && count($color) >= 3) {
            return [(int) $color[0], (int) $color[1], (int) $color[2]];
        }
        if (is_string($color)) {
            $color = ltrim($color, '#');
            if (strlen($color) === 3) {
                return [
                    hexdec($color[0] . $color[0]),
                    hexdec($color[1] . $color[1]),
                    hexdec($color[2] . $color[2]),
                ];
            }
            if (strlen($color) === 6) {
                return [
                    hexdec(substr($color, 0, 2)),
                    hexdec(substr($color, 2, 2)),
                    hexdec(substr($color, 4, 2)),
                ];
            }
            // Named colors
            $names = ['black' => [0, 0, 0], 'white' => [255, 255, 255],
                'red' => [255, 0, 0], 'green' => [0, 255, 0], 'blue' => [0, 0, 255]];
            if (isset($names[$color])) {
                return $names[$color];
            }

        }
        return [0, 0, 0];
    }
}
