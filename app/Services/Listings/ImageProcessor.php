<?php

namespace App\Services\Listings;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Decodifica archivos limitados, rechaza animación y recodifica derivados WebP sin metadatos. */
class ImageProcessor
{
    /**
     * Prepara archivos antes de bloquear la cuenta; el llamador compensa si falla la transacción.
     *
     * @return list<array<string, mixed>> Metadatos internos; ninguna ruta procede del cliente.
     *
     * @throws ValidationException Si formato, contenido, dimensiones o cantidad incumplen RP-05.
     */
    public function prepare(array $files): array
    {
        $prepared = [];
        try {
            if (count($files) > config('tradevector.listings.max_images')) {
                $this->invalid('Admite como máximo ocho fotos.');
            }
            foreach ($files as $file) {
                $prepared[] = $this->process($file);
            }

            return $prepared;
        } catch (\Throwable $exception) {
            $this->discard($prepared);
            throw $exception;
        }
    }

    /** Elimina únicamente objetos generados por esta preparación que no llegaron a vincularse. */
    public function discard(array $prepared): void
    {
        foreach ($prepared as $item) {
            Storage::disk('listing_media')->delete([$item['original_path'], $item['derived_path']]);
        }
    }

    /** Comprueba cabeceras antes de reservar memoria para píxeles y nunca expone el original. */
    private function process(mixed $file): array
    {
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > config('tradevector.listings.image_bytes')) {
            $this->invalid('Cada fotografía debe ser un archivo válido de hasta 5 MiB.');
        }
        $bytes = file_get_contents($file->getRealPath());
        $info = @getimagesizefromstring($bytes);
        $formats = [IMAGETYPE_JPEG => ['image/jpeg', ['jpg', 'jpeg']], IMAGETYPE_PNG => ['image/png', ['png']], IMAGETYPE_WEBP => ['image/webp', ['webp']]];
        if (! $info || ! isset($formats[$info[2]]) || $file->getMimeType() !== $formats[$info[2]][0]
            || ! in_array(strtolower($file->getClientOriginalExtension()), $formats[$info[2]][1], true)) {
            $this->invalid('El contenido y la extensión deben corresponder a JPEG, PNG o WebP. No se admite SVG.');
        }
        if ($info[0] <= 0 || $info[1] <= 0 || config('tradevector.listings.image_pixels') < $info[0] * $info[1]) {
            $this->invalid('La fotografía no puede superar 20 megapíxeles.');
        }
        $this->rejectAnimation($bytes, $info[2]);
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            $this->invalid('No se ha podido decodificar la fotografía de forma segura.');
        }
        $scale = min(1, config('tradevector.listings.derived_max_side') / max($info[0], $info[1]));
        $width = max(1, (int) floor($info[0] * $scale));
        $height = max(1, (int) floor($info[1] * $scale));
        $derived = imagecreatetruecolor($width, $height);
        imagealphablending($derived, false);
        imagesavealpha($derived, true);
        imagecopyresampled($derived, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        ob_start();
        try {
            $encoded = imagewebp($derived, null, 85);
            $safeBytes = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($derived);
            imagedestroy($image);
        }
        if (! $encoded || $safeBytes === '') {
            $this->invalid('No se pudo generar una versión segura de la fotografía.');
        }
        $uuid = (string) Str::uuid();
        $result = ['public_id' => $uuid, 'original_path' => $uuid.'/original', 'derived_path' => $uuid.'/safe.webp', 'mime' => 'image/webp', 'bytes' => strlen($safeBytes), 'width' => $width, 'height' => $height];
        try {
            Storage::disk('listing_media')->put($result['original_path'], $bytes);
            Storage::disk('listing_media')->put($result['derived_path'], $safeBytes);
        } catch (\Throwable $exception) {
            $this->discard([$result]);
            throw $exception;
        }

        return $result;
    }

    /** Recorre chunks estructurales: no confunde secuencias de píxeles con marcas de animación. */
    private function rejectAnimation(string $bytes, int $type): void
    {
        if ($type === IMAGETYPE_PNG) {
            for ($offset = 8, $size = strlen($bytes); $offset + 12 <= $size;) {
                $length = unpack('N', substr($bytes, $offset, 4))[1];
                $chunk = substr($bytes, $offset + 4, 4);
                if ($chunk === 'acTL') {
                    $this->invalid('No se admiten fotografías PNG animadas.');
                }
                if ($length > $size - $offset - 12) {
                    $this->invalid('La estructura PNG está incompleta.');
                }
                $offset += $length + 12;
                if ($chunk === 'IEND') {
                    break;
                }
            }
        }
        if ($type === IMAGETYPE_WEBP) {
            for ($offset = 12, $size = strlen($bytes); $offset + 8 <= $size;) {
                $chunk = substr($bytes, $offset, 4);
                $length = unpack('V', substr($bytes, $offset + 4, 4))[1];
                if (in_array($chunk, ['ANIM', 'ANMF'], true)) {
                    $this->invalid('No se admiten fotografías WebP animadas.');
                }
                if ($length > $size - $offset - 8) {
                    $this->invalid('La estructura WebP está incompleta.');
                }
                $offset += 8 + $length + ($length % 2);
            }
        }
    }

    /** Unifica los errores visibles del procesamiento sin revelar rutas del servidor. */
    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['photos' => $message]);
    }
}
