<?php

namespace App\Rules;

use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Project;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class TicketValidationRules
{
    public const TITLE_MAX_LENGTH = 255;

    public const DESCRIPTION_MAX_LENGTH = 255;

    /**
     * @return array<int, int>
     */
    public static function perPageOptions(): array
    {
        return [10, 25, 50];
    }

    /**
     * @return array<string, array<int, Enum|Exists|string>>
     */
    public static function ticket(Project $project): array
    {
        return [
            'title' => ['required', 'string', 'max:'.self::TITLE_MAX_LENGTH],
            'description' => ['nullable', 'string', 'max:'.self::DESCRIPTION_MAX_LENGTH],
            'type' => ['required', self::type()],
            'assignee_id' => self::assigneeId($project),
        ];
    }

    /**
     * @return array{titleMaxLength: int, descriptionMaxLength: int}
     */
    public static function fieldLimits(): array
    {
        return [
            'titleMaxLength' => self::TITLE_MAX_LENGTH,
            'descriptionMaxLength' => self::DESCRIPTION_MAX_LENGTH,
        ];
    }

    /**
     * @return array<string, array<int, Enum|Exists|string>>
     */
    public static function filters(Project $project): array
    {
        return [
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'type' => ['nullable', self::type()],
            'assignee_id' => self::assigneeId($project),
        ];
    }

    public static function type(): Enum
    {
        return Rule::enum(TicketType::class);
    }

    /**
     * @return array<int, string|Exists>
     */
    private static function assigneeId(Project $project): array
    {
        return [
            'integer',
            'nullable',
            Rule::exists('project_members', 'user_id')->where('project_id', $project->id),
        ];
    }
}
