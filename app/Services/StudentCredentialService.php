<?php

namespace App\Services;

use RuntimeException;

class StudentCredentialService
{
    private const LOGIN_DOMAIN = '@mimalakbarpandeyan.sch.id';

    public function loginEmail(string $nis): string
    {
        return $nis.self::LOGIN_DOMAIN;
    }

    public function initialPassword(string $nis): string
    {
        $key = $this->applicationKey();
        $digest = strtoupper(hash_hmac('sha256', $this->loginEmail($nis), $key));

        return implode('-', str_split(substr($digest, 0, 16), 4));
    }

    private function applicationKey(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            $key = $decoded !== false ? $decoded : '';
        }

        if ($key === '') {
            throw new RuntimeException('APP_KEY wajib tersedia untuk membuat kredensial siswa.');
        }

        return $key;
    }
}
