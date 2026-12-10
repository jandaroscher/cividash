<?php

// SPDX-FileCopyrightText: 2025-2026 JANDA+ROSCHER GmbH & Co. KG
//
// SPDX-License-Identifier: EUPL-1.2+

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copyright, caption and description of library items become per language, like alt text
 * and title before them. An existing value becomes the value of the default content language.
 */
return new class extends Migration
{
    /** Column => its type before the change; only copyright was limited to 255 characters. */
    private const COLUMNS = ['copyright' => 'string', 'caption' => 'text', 'description' => 'text'];

    public function up(): void
    {
        // TEXT holds 64 KB on MySQL and MariaDB; wrapping a full text in JSON with escapes outgrows it
        Schema::table('curator', function (Blueprint $table) {
            foreach (array_keys(self::COLUMNS) as $column) {
                $table->longText($column)->nullable()->change();
            }
        });

        $locale = config('app.default_content_locale');
        $this->rewrite(fn (string $value) => $this->isTranslated($value)
            ? $value
            : json_encode([$locale => $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // A JSON column lets search read the text of each language instead of the raw JSON
        Schema::table('curator', function (Blueprint $table) {
            foreach (array_keys(self::COLUMNS) as $column) {
                $table->json($column)->nullable()->using("\"{$column}\"::json")->change();
            }
        });
    }

    public function down(): void
    {
        // The escaped JSON can exceed TEXT on MySQL and MariaDB, the unwrapped text fits again
        Schema::table('curator', function (Blueprint $table) {
            foreach (array_keys(self::COLUMNS) as $column) {
                $table->longText($column)->nullable()->change();
            }
        });

        $locale = config('app.default_content_locale');
        $this->rewrite(function (string $value, string $column) use ($locale) {
            if (! $this->isTranslated($value)) {
                return $value;
            }
            $translations = json_decode($value, true);
            // An empty default language text must not hide a text another language has
            $text = (string) collect([$locale => $translations[$locale] ?? null] + $translations)
                ->first(fn ($text) => $text !== null && $text !== '', '');

            return self::COLUMNS[$column] === 'string' ? mb_substr($text, 0, 255) : $text;
        });

        Schema::table('curator', function (Blueprint $table) {
            foreach (self::COLUMNS as $column => $type) {
                $table->{$type}($column)->nullable()->change();
            }
        });
    }

    /**
     * Already converted: a JSON object keyed only by content languages with text values,
     * so running up twice changes nothing. Any other text, JSON or not, is a legacy value.
     */
    private function isTranslated(string $value): bool
    {
        $decoded = json_decode($value, true);

        return is_array($decoded) && $decoded !== [] && ! array_is_list($decoded)
            && array_diff(array_keys($decoded), config('app.available_locales')) === []
            && collect($decoded)->every(fn ($text) => $text === null || is_string($text));
    }

    /** @param  Closure(string, string): string  $convert */
    private function rewrite(Closure $convert): void
    {
        DB::table('curator')->select(['id', ...array_keys(self::COLUMNS)])->orderBy('id')->each(function ($row) use ($convert) {
            $values = [];
            foreach (array_keys(self::COLUMNS) as $column) {
                if ($row->{$column} === '') {
                    $values[$column] = null; // not valid JSON
                } elseif ($row->{$column} !== null) {
                    $values[$column] = $convert($row->{$column}, $column);
                }
            }
            if ($values !== []) {
                DB::table('curator')->where('id', $row->id)->update($values);
            }
        });
    }
};
