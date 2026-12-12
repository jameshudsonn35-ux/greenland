<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Currency extends Model
{
    use HasDisplayMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_fiat' => 'boolean', 'is_active' => 'boolean', 'decimal_places' => 'integer'];
    }

    public function getFlagCodeAttribute(): ?string
    {
        $characters = mb_str_split((string) $this->glyph, 1, 'UTF-8');

        if (count($characters) !== 2) {
            return null;
        }

        $code = '';

        foreach ($characters as $character) {
            $codePoint = mb_ord($character, 'UTF-8');

            if ($codePoint < 0x1F1E6 || $codePoint > 0x1F1FF) {
                return null;
            }

            $code .= chr($codePoint - 0x1F1E6 + ord('A'));
        }

        return strtolower($code);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(CurrencySetting::class, 'currency_code', 'code');
    }
}