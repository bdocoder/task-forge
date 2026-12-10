<?php

namespace App\Rules;

class ProjectValidationRules
{
    public const TITLE_MIN_LENGTH = 2;

    public const TITLE_MAX_LENGTH = 64;

    public const DESCRIPTION_MAX_LENGTH = 255;

    /**
     * @return array<string, array<int, string>>
     */
    public static function details(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'min:'.self::TITLE_MIN_LENGTH,
                'max:'.self::TITLE_MAX_LENGTH,
            ],
            'description' => [
                'string',
                'nullable',
                'max:'.self::DESCRIPTION_MAX_LENGTH,
            ],
        ];
    }

    /**
     * @return array{titleMinLength: int, titleMaxLength: int, descriptionMaxLength: int}
     */
    public static function fieldLimits(): array
    {
        return [
            'titleMinLength' => self::TITLE_MIN_LENGTH,
            'titleMaxLength' => self::TITLE_MAX_LENGTH,
            'descriptionMaxLength' => self::DESCRIPTION_MAX_LENGTH,
        ];
    }
}
