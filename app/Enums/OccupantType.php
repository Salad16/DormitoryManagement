<?php

declare(strict_types=1);

namespace App\Enums;

/** Who is asking for a bed: a student or a teacher. */
enum OccupantType: string
{
    case Student = 'student';
    case Teacher = 'teacher';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Teacher => 'Employee',
        };
    }

    /** Label of the identification number we ask for. */
    public function idLabel(): string
    {
        return match ($this) {
            self::Student => 'Student number',
            self::Teacher => 'Employee ID',
        };
    }

    public function affiliationLabel(): string
    {
        return match ($this) {
            self::Student => 'School / program',
            self::Teacher => 'Work',
        };
    }
}
