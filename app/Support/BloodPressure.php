<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Support\Collection;

/**
 * Blood pressure rules in one place.
 * Groups follow the 2025 AHA/ACC guideline for adults. The higher of the two numbers decides.
 */
class BloodPressure
{
    /** From low to dangerous */
    public const GROUPS = ['low', 'normal', 'raised', 'high1', 'high2', 'severe'];

    public static function group(int $systolic, int $diastolic): string
    {
        return match (true) {
            $systolic < 90 => 'low',
            $systolic > 180 || $diastolic > 120 => 'severe',
            $systolic >= 140 || $diastolic >= 90 => 'high2',
            $systolic >= 130 || $diastolic >= 80 => 'high1',
            $systolic >= 120 => 'raised',
            $diastolic < 60 => 'low',
            default => 'normal',
        };
    }

    /** The name shown to people. */
    public static function label(string $group): string
    {
        return __([
            'severe' => 'Dangerously high',
            'high2' => 'High, stage 2',
            'high1' => 'High, stage 1',
            'raised' => 'A little raised',
            'low' => 'Low',
            'normal' => 'Normal',
        ][$group]);
    }

    /** Average of many readings, or null when there are none. */
    public static function average(Collection $readings): ?array
    {
        if ($readings->isEmpty()) {
            return null;
        }

        return [
            'systolic' => (int) round($readings->avg('systolic')),
            'diastolic' => (int) round($readings->avg('diastolic')),
            'count' => $readings->count(),
        ];
    }

    /** For the records page and for the report: all day, before noon, from 5 pm on, and how many were below the target. */
    public static function summary(Person $person, Collection $readings): array
    {
        return [
            'average' => self::average($readings),
            'morning' => self::average($readings->filter(fn ($reading) => $reading->taken_at->hour < 12)),
            'evening' => self::average($readings->filter(fn ($reading) => $reading->taken_at->hour >= 17)),
            'atTarget' => $readings->filter(fn ($reading) => $reading->atTarget($person))->count(),
        ];
    }

    /** Limits used by every form that takes a reading. */
    public static function rules(): array
    {
        return [
            'systolic' => ['required', 'integer', 'between:50,300', 'gt:diastolic'],
            'diastolic' => ['required', 'integer', 'between:20,200'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
        ];
    }
}
