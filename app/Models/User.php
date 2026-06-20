<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'tier'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the portfolios for the user.
     */
    public function portfolios()
    {
        return $this->hasMany(Portfolio::class);
    }

    /**
     * Get the default portfolio for the user.
     */
    public function defaultPortfolio()
    {
        return $this->hasOne(Portfolio::class)->where('is_default', true);
    }

    /**
     * Get the trades for the user.
     */
    public function trades()
    {
        return $this->hasMany(Trade::class);
    }

    /**
     * Get the journal entries for the user.
     */
    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }

    /**
     * Get the watchlists for the user.
     */
    public function watchlists()
    {
        return $this->hasMany(Watchlist::class);
    }

    /**
     * Check if user is pro tier.
     */
    public function isPro(): bool
    {
        return $this->tier === 'pro';
    }

    /**
     * Get the trade plans for the user.
     */
    public function tradePlans()
    {
        return $this->hasMany(TradePlan::class);
    }

    /**
     * Get the risk profiles for the user.
     */
    public function riskProfiles()
    {
        return $this->hasMany(RiskProfile::class);
    }

    /**
     * Get the risk calculations for the user.
     */
    public function riskCalculations()
    {
        return $this->hasMany(RiskCalculation::class);
    }
}
