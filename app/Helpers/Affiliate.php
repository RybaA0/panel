<?php

namespace Pterodactyl\Helpers;


use Pterodactyl\Models\User;

class Affiliate
{
    /**
     * @param User $user
     * @return string
     */
    public static function generateCode(User $user): string
    {
        // If user has custom affiliate code, use it
        if ($user->affiliate_code) {
            return $user->affiliate_code;
        }
        
        // Otherwise generate default code based on user ID
        return self::referralEncode($user->id);
    }

    /**
     * @param string $code
     * @return int
     */
    public static function decodeCode(string $code): ?int
    {
        // First try to find user by custom affiliate code
        $user = User::where('affiliate_code', $code)->first();
        if ($user) {
            return $user->id;
        }
        
        // If not found, try to decode as numeric code
        return self::referralDecode($code);
    }

    /**
     * Get user by affiliate code
     *
     * @param string $code
     * @return User|null
     */
    public static function getUserByAffiliateCode(string $code): ?User
    {
        return User::where('affiliate_code', $code)->first();
    }

    /**
     * Generate a unique affiliate code
     *
     * @return string
     */
    public static function generateUniqueCode(): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $length = 8;
        
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (User::where('affiliate_code', $code)->exists());
        
        return $code;
    }

    /**
     * @param int $num
     * @return string
     */
    private static function referralEncode(int $num): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $base = strlen($alphabet);
        $str = '';
        while ($num > 0) {
            $str = $alphabet[$num % $base] . $str;
            $num = intdiv($num, $base);
        }

        // pad to minimum length 6
        return str_pad($str ?: '0', 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param string $str
     * @return int
     */
    private static function referralDecode(string $str): int
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $base = strlen($alphabet);

        // remove padding zeros
        $str = ltrim($str, '0');

        $num = 0;
        foreach (str_split($str) as $char) {
            $num = $num * $base + strpos($alphabet, $char);
        }
        return $num;
    }
}