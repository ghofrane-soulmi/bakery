<?php

namespace App\Support\Concerns;

use Illuminate\Database\Eloquent\Model;
use Vinkla\Hashids\Facades\Hashids;

/**
 * Exposes models through a Hashid (encodeHex / decodeHex) instead of the raw id,
 * in URLs, the API and broadcast payloads.
 *
 * @mixin Model
 */
trait HasHashid
{
    public static function encodeHashid(int $id): string
    {
        return Hashids::encodeHex(dechex($id));
    }

    public static function decodeHashid(string $hashid): ?int
    {
        $hex = Hashids::decodeHex($hashid);

        return $hex === '' ? null : (int) hexdec($hex);
    }

    public function getHashidAttribute(): string
    {
        return static::encodeHashid((int) $this->getKey());
    }

    public static function findByHashid(string $hashid): ?static
    {
        $id = static::decodeHashid($hashid);

        return $id === null ? null : static::query()->find($id);
    }

    public static function findByHashidOrFail(string $hashid): static
    {
        $id = static::decodeHashid($hashid);

        return static::query()->findOrFail($id ?? 0);
    }
}
