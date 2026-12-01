<?php

namespace App\Models;

use Database\Factories\GlobalSkillFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GlobalSkill extends Model
{
    /** @use HasFactory<GlobalSkillFactory> */
    use HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_certification' => 'bool',
            'is_active' => 'bool',
        ];
    }

    /** @return HasMany<Skill, $this> */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class, 'global_skill_id');
    }
}
