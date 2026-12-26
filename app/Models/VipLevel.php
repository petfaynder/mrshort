<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VipLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'icon',
        'color',
        'min_earnings',
        'max_earnings',
        'cpm_bonus_percent',
        'spin_extra',
        'benefits',
        'order',
        'is_active',
    ];

    protected $casts = [
        'min_earnings' => 'decimal:2',
        'max_earnings' => 'decimal:2',
        'cpm_bonus_percent' => 'integer',
        'spin_extra' => 'integer',
        'benefits' => 'array',
        'order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'vip_level_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(UserVipHistory::class);
    }

    /**
     * Get VIP level by earnings (no decimal dead-zone between tiers)
     */
    public static function getByEarnings(float $earnings): ?self
    {
        return self::where('is_active', true)
            ->where('min_earnings', '<=', max(0, $earnings))
            ->orderByDesc('min_earnings')
            ->orderByDesc('order')
            ->first();
    }

    /**
     * Get all active levels ordered
     */
    public static function getAllActive()
    {
        return self::where('is_active', true)
            ->orderBy('order')
            ->get();
    }

    /**
     * Get display name with icon
     */
    public function getDisplayNameAttribute(): string
    {
        return ($this->icon ? $this->icon . ' ' : '') . $this->name;
    }

    /**
     * Get earning range text
     */
    public function getEarningRangeAttribute(): string
    {
        if ($this->max_earnings === null) {
            return '$' . number_format($this->min_earnings) . '+';
        }
        return '$' . number_format($this->min_earnings) . ' - $' . number_format($this->max_earnings);
    }

    /**
     * Get deduplicated English benefits list
     */
    public function getBenefitsListAttribute(): array
    {
        $list = [];
        $seenNormalized = [];

        $addBenefit = function (string $item) use (&$list, &$seenNormalized): void {
            $trimmed = trim($item);
            if ($trimmed === '') {
                return;
            }
            $norm = mb_strtolower(preg_replace('/\s+/', ' ', $trimmed));
            if (!isset($seenNormalized[$norm])) {
                $seenNormalized[$norm] = true;
                $list[] = $trimmed;
            }
        };

        if ($this->cpm_bonus_percent > 0) {
            $addBenefit('+' . $this->cpm_bonus_percent . '% CPM Bonus');
        }

        if ($this->spin_extra > 0) {
            $spinWord = $this->spin_extra === 1 ? 'Spin' : 'Spins';
            $addBenefit('+' . $this->spin_extra . ' Extra Daily ' . $spinWord);
        }

        $translations = [
            'standart özellikler' => 'Standard features',
            'hızlı para çekme' => 'Fast withdrawals',
            'öncelikli destek' => 'Priority support',
            'özel diamond rozeti' => 'Exclusive Diamond badge',
            'vip sohbet erişimi' => 'VIP chat access',
        ];

        if (is_array($this->benefits)) {
            foreach ($this->benefits as $benefit) {
                $text = trim((string) $benefit);
                if ($text === '') {
                    continue;
                }

                // Translate legacy Turkish spin benefits & skip redundant CPM/spin entries
                if (preg_match('/^\+(\d+)\s*(Günlük Spin|Extra Daily Spin\(s\)|Extra Daily Spins?|Daily Spins?)$/iu', $text, $m)) {
                    $num = (int) $m[1];
                    if ($this->spin_extra > 0 && $num === (int) $this->spin_extra) {
                        continue;
                    }
                    $text = '+' . $num . ' Extra Daily ' . ($num === 1 ? 'Spin' : 'Spins');
                } elseif (preg_match('/^\+(\d+)%\s*CPM\s*Bonus$/iu', $text, $m)) {
                    $num = (int) $m[1];
                    if ($this->cpm_bonus_percent > 0 && $num === (int) $this->cpm_bonus_percent) {
                        continue;
                    }
                    $text = '+' . $num . '% CPM Bonus';
                } else {
                    $lower = mb_strtolower($text);
                    if (isset($translations[$lower])) {
                        $text = $translations[$lower];
                    }
                }

                $addBenefit($text);
            }
        }

        return $list;
    }
}
