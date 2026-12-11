<?php

/**
 * Profielfoto: nakijken, bijsnijden en als webp bewaren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Avatar
{
    /** Bewaart een opgeladen foto; geeft een foutmelding terug, of null als het gelukt is. */
    public static function store(int $playerId, array $upload): ?string
    {
        $file = $upload['tmp_name'] ?? '';
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        $max = config('spelers.avatar');
        if ($error === UPLOAD_ERR_NO_FILE) {
            return 'Kies eerst een foto.';
        }
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($upload['size'] ?? 0) > $max['max_bytes']) {
            return 'Deze foto is te zwaar. Kies een kleinere.';
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file) || !is_uploaded_file($file)) {
            return 'De foto kwam niet goed door. Probeer het opnieuw.';
        }

        // De inhoud telt, niet de naam of het type dat de browser opgeeft.
        $info = @getimagesize($file);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return 'Dit is geen foto. Kies een jpg, png of webp.';
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > $max['max_pixels']) {
            return 'Deze foto is te groot. Kies een kleinere.';
        }
        $source = @imagecreatefromstring((string) file_get_contents($file));
        if ($source === false) {
            return 'Deze foto is beschadigd. Kies een andere.';
        }

        $source = self::upright($source, $file, $info[2]);
        $name = bin2hex(random_bytes(16)) . '.webp';
        if (!is_dir(self::folder())) {
            mkdir(self::folder(), 0755, true);
        }
        if (!imagewebp(self::square($source, (int) $max['size']), self::folder() . $name, 84)) {
            return 'De foto bewaren lukte niet. Probeer het later opnieuw.';
        }
        self::replace($playerId, $name);

        return null;
    }

    public static function remove(int $playerId): void
    {
        self::replace($playerId, null);
    }

    private static function replace(int $playerId, ?string $name): void
    {
        $old = Db::value('SELECT avatar FROM users WHERE id = ?', [$playerId]);
        Db::run('UPDATE users SET avatar = ? WHERE id = ?', [$name, $playerId]);
        if ($old !== null && preg_match('/^[a-f0-9]{32}\.webp$/', $old) && is_file(self::folder() . $old)) {
            unlink(self::folder() . $old);
        }
    }

    /** Draait een gsm-foto rechtop. */
    private static function upright(\GdImage $image, string $file, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
            return $image;
        }
        $angle = match ((int) (@exif_read_data($file)['Orientation'] ?? 1)) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    /** Vierkant uit het midden, op een donkere achtergrond voor doorzichtige beelden. */
    private static function square(\GdImage $source, int $size): \GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $target = imagecreatetruecolor($size, $size);
        imagefill($target, 0, 0, imagecolorallocate($target, 18, 18, 18));
        imagecopyresampled($target, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);

        return $target;
    }

    private static function folder(): string
    {
        return PUBLIC_ROOT . '/uploads/avatars/';
    }
}
