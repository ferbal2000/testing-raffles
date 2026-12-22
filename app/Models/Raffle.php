<?php

namespace App\Models;

use App\Actions\PublishRaffle;
use App\Enums\RaffleStatus;
use App\Exceptions\InvalidRaffleTransition;
use Carbon\CarbonImmutable;
use Database\Factories\RaffleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

#[Fillable([
    'title',
    'prize_product_id',
    'status',
    'starts_at',
    'ends_at',
    'participation_opened_at',
    'participation_closed_at',
    'participation_closed_reason',
    'participation_closed_by_admin_id',
])]
class Raffle extends Model
{
    /** @use HasFactory<RaffleFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RaffleStatus::class,
            'prize_required' => 'boolean',
            'prize_product_id' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'participation_opened_at' => 'immutable_datetime',
            'participation_closed_at' => 'immutable_datetime',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'participation_closed_by_admin_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(RaffleRegistration::class);
    }

    public function prizeProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'prize_product_id');
    }

    public function prize(): HasOne
    {
        // The potentially large encoded image is loaded only by the image endpoint.
        return $this->hasOne(RafflePrize::class)->select([
            'raffle_id', 'product_id', 'name', 'description', 'price_cents', 'image_mime', 'created_at',
        ]);
    }

    public function draw(): HasOne
    {
        return $this->hasOne(RaffleDraw::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $raffle): void {
            $raffle->status = RaffleStatus::Draft;
        });
    }

    public function publish(): void
    {
        $this->ensureIsPersisted();

        app(PublishRaffle::class)->execute($this);
    }

    public function canPublish(): bool
    {
        return $this->status === RaffleStatus::Draft;
    }

    public function close(?CarbonImmutable $closedAt = null, string $reason = 'raffle_closed', ?Admin $admin = null): void
    {
        $this->ensureIsPersisted();

        if (! $this->canClose()) {
            throw InvalidRaffleTransition::from($this->status->value, RaffleStatus::Closed->value);
        }

        $attributes = ['status' => RaffleStatus::Closed];

        if ($this->canCloseParticipation()) {
            $attributes += [
                'participation_closed_at' => $closedAt ?? CarbonImmutable::now(),
                'participation_closed_reason' => $reason,
                'participation_closed_by_admin_id' => $admin?->getKey(),
            ];
        }

        $this->forceFill($attributes)->save();
    }

    public function canClose(): bool
    {
        return $this->status === RaffleStatus::Published;
    }

    public function canAcceptParticipants(): bool
    {
        return $this->status === RaffleStatus::Published
            && $this->participation_opened_at !== null
            && $this->participation_closed_at === null;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', RaffleStatus::Published);
    }

    public function canOpenParticipation(): bool
    {
        return $this->status === RaffleStatus::Published
            && $this->participation_opened_at === null
            && $this->participation_closed_at === null;
    }

    public function canCloseParticipation(): bool
    {
        return $this->status === RaffleStatus::Published
            && $this->participation_opened_at !== null
            && $this->participation_closed_at === null;
    }

    public function openParticipation(CarbonImmutable $openedAt): void
    {
        $this->ensureIsPersisted();

        if (! $this->canOpenParticipation()) {
            throw InvalidRaffleTransition::from($this->status->value, 'participation_open');
        }

        $this->forceFill([
            'participation_opened_at' => $openedAt,
        ])->save();
    }

    public function closeParticipation(CarbonImmutable $closedAt, string $reason = 'admin_closed', ?Admin $admin = null): void
    {
        $this->ensureIsPersisted();

        if (! $this->canCloseParticipation()) {
            throw InvalidRaffleTransition::from($this->status->value, 'participation_close');
        }

        $this->forceFill([
            'participation_closed_at' => $closedAt,
            'participation_closed_reason' => $reason,
            'participation_closed_by_admin_id' => $admin?->getKey(),
        ])->save();
    }

    /**
     * @return Attribute<string, RaffleStatus|string>
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            set: fn (RaffleStatus|string $value) => $value instanceof RaffleStatus
                ? $value->value
                : RaffleStatus::from($value)->value,
        );
    }

    private function ensureIsPersisted(): void
    {
        if (! $this->exists) {
            throw new LogicException('Cannot transition an unsaved raffle.');
        }
    }
}
