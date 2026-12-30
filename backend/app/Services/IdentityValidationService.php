<?php

namespace App\Services;

use Closure;

class IdentityValidationService
{
    /**
     * Common country ISO codes with English/Arabic labels and dialing codes.
     */
    public static function countries(): array
    {
        return [
            'EG' => ['en' => 'Egypt', 'ar' => 'مصر', 'dial' => '+20'],
            'SA' => ['en' => 'Saudi Arabia', 'ar' => 'السعودية', 'dial' => '+966'],
            'AE' => ['en' => 'United Arab Emirates', 'ar' => 'الإمارات', 'dial' => '+971'],
            'KW' => ['en' => 'Kuwait', 'ar' => 'الكويت', 'dial' => '+965'],
            'QA' => ['en' => 'Qatar', 'ar' => 'قطر', 'dial' => '+974'],
            'BH' => ['en' => 'Bahrain', 'ar' => 'البحرين', 'dial' => '+973'],
            'OM' => ['en' => 'Oman', 'ar' => 'عُمان', 'dial' => '+968'],
            'JO' => ['en' => 'Jordan', 'ar' => 'الأردن', 'dial' => '+962'],
            'LB' => ['en' => 'Lebanon', 'ar' => 'لبنان', 'dial' => '+961'],
            'PS' => ['en' => 'Palestine', 'ar' => 'فلسطين', 'dial' => '+970'],
            'IQ' => ['en' => 'Iraq', 'ar' => 'العراق', 'dial' => '+964'],
            'MA' => ['en' => 'Morocco', 'ar' => 'المغرب', 'dial' => '+212'],
            'TN' => ['en' => 'Tunisia', 'ar' => 'تونس', 'dial' => '+216'],
            'DZ' => ['en' => 'Algeria', 'ar' => 'الجزائر', 'dial' => '+213'],
            'LY' => ['en' => 'Libya', 'ar' => 'ليبيا', 'dial' => '+218'],
            'SD' => ['en' => 'Sudan', 'ar' => 'السودان', 'dial' => '+249'],
            'YE' => ['en' => 'Yemen', 'ar' => 'اليمن', 'dial' => '+967'],
            'SY' => ['en' => 'Syria', 'ar' => 'سوريا', 'dial' => '+963'],
            'GB' => ['en' => 'United Kingdom', 'ar' => 'المملكة المتحدة', 'dial' => '+44'],
            'US' => ['en' => 'United States', 'ar' => 'الولايات المتحدة', 'dial' => '+1'],
            'DE' => ['en' => 'Germany', 'ar' => 'ألمانيا', 'dial' => '+49'],
            'FR' => ['en' => 'France', 'ar' => 'فرنسا', 'dial' => '+33'],
            'IT' => ['en' => 'Italy', 'ar' => 'إيطاليا', 'dial' => '+39'],
            'ES' => ['en' => 'Spain', 'ar' => 'إسبانيا', 'dial' => '+34'],
            'NL' => ['en' => 'Netherlands', 'ar' => 'هولندا', 'dial' => '+31'],
            'TR' => ['en' => 'Turkey', 'ar' => 'تركيا', 'dial' => '+90'],
            'KE' => ['en' => 'Kenya', 'ar' => 'كينيا', 'dial' => '+254'],
            'ET' => ['en' => 'Ethiopia', 'ar' => 'إثيوبيا', 'dial' => '+251'],
            'NG' => ['en' => 'Nigeria', 'ar' => 'نيجيريا', 'dial' => '+234'],
            'ZA' => ['en' => 'South Africa', 'ar' => 'جنوب أفريقيا', 'dial' => '+27'],
            'CA' => ['en' => 'Canada', 'ar' => 'كندا', 'dial' => '+1'],
            'AU' => ['en' => 'Australia', 'ar' => 'أستراليا', 'dial' => '+61'],
            'IN' => ['en' => 'India', 'ar' => 'الهند', 'dial' => '+91'],
            'PK' => ['en' => 'Pakistan', 'ar' => 'باكستان', 'dial' => '+92'],
            'CN' => ['en' => 'China', 'ar' => 'الصين', 'dial' => '+86'],
            'JP' => ['en' => 'Japan', 'ar' => 'اليابان', 'dial' => '+81'],
            'RU' => ['en' => 'Russia', 'ar' => 'روسيا', 'dial' => '+7'],
            'OTHER' => ['en' => 'Other Country', 'ar' => 'دولة أخرى', 'dial' => '+'],
        ];
    }

    public static function countryLabel(?string $code): string
    {
        $countries = self::countries();
        $key = strtoupper((string) $code);
        if (! isset($countries[$key])) {
            return $key;
        }

        return app()->getLocale() === 'ar' ? $countries[$key]['ar'] : $countries[$key]['en'];
    }

    public static function dialCodes(): array
    {
        $codes = [];
        foreach (self::countries() as $iso => $info) {
            if ($info['dial'] === '+') {
                continue;
            }
            $codes[$info['dial']] = $info['dial'] . ' (' . (app()->getLocale() === 'ar' ? $info['ar'] : $info['en']) . ')';
        }

        return $codes;
    }

    /**
     * Normalize Arabic-Indic digits to ASCII digits.
     */
    public static function normalizeDigits(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }

    /**
     * Validation closure for country-aware ID/passport number.
     */
    public static function idNumberRule(?string $nationality, ?string $idType): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($nationality, $idType): void {
            if (! is_string($value)) {
                $fail(__('Enter a valid ID or passport number.'));

                return;
            }

            $normalized = strtoupper(trim(self::normalizeDigits($value)));
            $nat = strtoupper(trim((string) $nationality));
            $type = strtolower(trim((string) $idType));

            if ($nat === 'EG' && $type === 'national_id') {
                if (! preg_match('/\A[23][0-9]{13}\z/', $normalized)) {
                    $fail(__('Egyptian National ID must be 14 digits starting with 2 or 3.'));
                }

                return;
            }

            if ($type === 'passport') {
                if (! preg_match('/\A[A-Z0-9][A-Z0-9\- ]{4,19}\z/', $normalized)) {
                    $fail(__('Passport number must be 5 to 20 letters or digits.'));
                }

                return;
            }

            // International national ID / other ID types
            if (! preg_match('/\A[A-Z0-9][A-Z0-9\- ]{3,29}\z/', $normalized)) {
                $fail(__('ID number must be 4 to 30 letters or digits.'));
            }
        };
    }

    /**
     * Validation closure for country-code-aware phone numbers.
     */
    public static function phoneRule(?string $countryCode): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($countryCode): void {
            if (! is_string($value)) {
                $fail(__('Enter a valid phone number.'));

                return;
            }

            $digits = preg_replace('/\D+/', '', self::normalizeDigits($value));
            $dial = trim((string) $countryCode);

            if ($dial === '+20') {
                // Accept 01xxxxxxxxx (11 digits) or 1xxxxxxxxx (10 digits)
                $local = (strlen($digits) === 11 && str_starts_with($digits, '0'))
                    ? substr($digits, 1)
                    : $digits;
                if (! preg_match('/\A1[0125][0-9]{8}\z/', $local)) {
                    $fail(__('Enter a valid Egyptian mobile number (e.g. 01012345678).'));
                }

                return;
            }

            if (strlen($digits) < 6 || strlen($digits) > 15) {
                $fail(__('Phone number must be between 6 and 15 digits.'));
            }
        };
    }

    public static function normalizePhone(string $countryCode, string $phone): string
    {
        $digits = preg_replace('/\D+/', '', self::normalizeDigits($phone));
        if (trim($countryCode) === '+20' && strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '0' . $digits;
        }

        return $digits;
    }

    public static function normalizeIdNumber(string $idNumber): string
    {
        return strtoupper(preg_replace('/\s+/', '', self::normalizeDigits($idNumber)));
    }
}
