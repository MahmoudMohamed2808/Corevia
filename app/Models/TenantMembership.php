<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TenantMembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantMembership extends Model
{
    /** @use HasFactory<TenantMembershipFactory> */
    use Auditable, BelongsToTenant, HasFactory, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'joined_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsToMany<Branch, $this> */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(
            Branch::class,
            'membership_branches',
            'tenant_membership_id',
            'branch_id',
        )->withPivot(['id', 'is_default']);
    }

    /** @return HasMany<MembershipRoleAssignment> */
    public function roleAssignments(): HasMany
    {
        return $this->hasMany(MembershipRoleAssignment::class, 'tenant_membership_id');
    }

    /** @return HasOne<Employee, $this> */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class, 'tenant_membership_id');
    }
}
