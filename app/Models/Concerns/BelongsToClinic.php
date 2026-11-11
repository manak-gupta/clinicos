<?php

namespace App\Models\Concerns;

use App\Models\Clinic;
use App\Support\CurrentClinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Multi-tenancy for clinic-owned models (single database, clinic_id column).
 *
 * While a clinic is current (every staff and public request), every query on the model is
 * limited to that clinic, including route-model binding, so another clinic's record resolves
 * to a 404 rather than leaking. New records are stamped with the current clinic automatically.
 * Policies check clinic_id as well, as a second layer.
 *
 * Without a current clinic (console commands, the reminder job), queries span all clinics on
 * purpose; that code must scope explicitly.
 *
 * @mixin Model
 */
trait BelongsToClinic
{
    public static function bootBelongsToClinic(): void
    {
        static::addGlobalScope('clinic', function (Builder $builder): void {
            $current = app(CurrentClinic::class);
            if ($current->has()) {
                $builder->where($builder->getModel()->qualifyColumn('clinic_id'), $current->id());
            }
        });

        static::creating(function (Model $model): void {
            $current = app(CurrentClinic::class);
            if ($model->getAttribute('clinic_id') === null && $current->has()) {
                $model->setAttribute('clinic_id', $current->id());
            }
        });
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }
}
