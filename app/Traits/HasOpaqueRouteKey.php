<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use LogicException;

trait HasOpaqueRouteKey
{
    public static function resolveOpaqueKey(?string $token): ?self
    {
        if ($token === null || preg_match('/\A[a-f0-9]{24}\z/i', $token) !== 1) {
            return null;
        }

        $model = new static;
        $decodedId = $model->decodeOpaqueRouteKey($token);

        if ($decodedId === null) {
            return null;
        }

        return $model->newQuery()->whereKey($decodedId)->first();
    }

    public function getRouteKey()
    {
        $id = $this->getKey();

        if ((! is_int($id) && (! is_string($id) || ! ctype_digit($id))) || (int) $id < 1 || (int) $id > 4294967295) {
            throw new LogicException('Opaque route keys require a persisted integer ID no greater than 4294967295.');
        }

        $payload = bin2hex(pack('N', (int) $id) ^ $this->opaqueRouteKeyMask());
        $signature = substr(
            hash_hmac('sha256', 'v1|'.$this->getTable().'|'.$payload, $this->opaqueRouteKeySecret()),
            0,
            16
        );

        return $payload.$signature;
    }

    /**
     * @return Model|null
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $model = static::resolveOpaqueKey(is_string($value) ? $value : null);

        if ($model === null) {
            abort(404);
        }

        return $model;
    }

    private function decodeOpaqueRouteKey(string $value): ?int
    {
        $opaqueKey = strtolower($value);
        $payload = substr($opaqueKey, 0, 8);
        $signature = substr($opaqueKey, 8, 16);
        $expectedSignature = substr(
            hash_hmac('sha256', 'v1|'.$this->getTable().'|'.$payload, $this->opaqueRouteKeySecret()),
            0,
            16
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $maskedId = hex2bin($payload);
        if ($maskedId === false) {
            return null;
        }

        $decodedId = unpack('Nid', $maskedId ^ $this->opaqueRouteKeyMask())['id'] ?? null;

        return is_int($decodedId) && $decodedId > 0 ? $decodedId : null;
    }

    private function opaqueRouteKeyMask(): string
    {
        return substr(
            hash_hmac('sha256', 'opaque-route-id:v1|'.$this->getTable(), $this->opaqueRouteKeySecret(), true),
            0,
            4
        );
    }

    private function opaqueRouteKeySecret(): string
    {
        $key = config('app.key');

        if (! is_string($key) || $key === '') {
            throw new LogicException('APP_KEY is required to generate opaque route keys.');
        }

        return $key;
    }
}
