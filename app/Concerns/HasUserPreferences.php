<?php

namespace App\Concerns;

use App\Events\UserLoggedIn;
use App\Events\UserPreferencesApplied;
use App\Models\User;
use App\ValueObjects\UserPreferences;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

trait HasUserPreferences
{
    private ?UserPreferences $preferencesObject = null;

    /**
     * Get preferences as object
     */
    public function getPreferencesObject(): UserPreferences
    {
        if (! $this->preferencesObject) {
            $preferences = $this->preferences;

            if (is_string($preferences)) {
                $decodedPreferences = json_decode($preferences, true);
                $preferences = is_array($decodedPreferences) ? $decodedPreferences : [];
            }

            $this->preferencesObject = UserPreferences::fromArray(is_array($preferences) ? $preferences : []);
        }

        return $this->preferencesObject;
    }

    /**
     * Update last login
     */
    public function updateLastLogin(?DateTimeInterface $time = null): void
    {
        $this->last_login_at = $time ?? now();
        $this->inactive_learning_reminded_at = null;
        $this->saveQuietly();

        // Dispatch event for analytics
        event(new UserLoggedIn($this));
    }

    /**
     * Check if user is online (active in last 5 minutes)
     */
    public function isOnline(): bool
    {
        return $this->last_login_at &&
            $this->last_login_at->gt(now()->subMinutes(5));
    }

    /**
     * Get last seen in human readable format
     */
    public function getLastSeenAttribute(): ?string
    {
        if (! $this->last_login_at) {
            return null;
        }

        return $this->last_login_at->diffForHumans();
    }

    /**
     * Get last login time with timezone from preferences
     */
    public function getLastLoginInTimezoneAttribute(): ?string
    {
        if (! $this->last_login_at) {
            return null;
        }

        $timezone = $this->getPreferencesObject()->getTimezone();

        return $this->last_login_at->copy()->setTimezone($timezone)->format(
            $this->getPreferencesObject()->getDateFormat().' H:i'
        );
    }

    /**
     * Scope users online in last X minutes
     */
    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeOnline(Builder $query, int $minutes = 5): Builder
    {
        return $query->where('last_login_at', '>=', now()->subMinutes($minutes));
    }

    /**
     * Scope users not logged in since date
     */
    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeInactiveSince(Builder $query, DateTimeInterface $date): Builder
    {
        return $query->where(function (Builder $query) use ($date): void {
            $query->where('last_login_at', '<=', $date)
                ->orWhereNull('last_login_at');
        });
    }

    /**
     * Get preference
     */
    public function getPreference(string $key, mixed $default = null): mixed
    {
        return $this->getPreferencesObject()->get($key, $default);
    }

    /**
     * Set preference
     */
    public function setPreference(string $key, mixed $value): self
    {
        $preferences = $this->getPreferencesObject();
        $preferences->set($key, $value);

        $this->preferences = $preferences->toArray();
        $this->save();

        return $this;
    }

    /**
     * Set multiple preferences at once
     */
    public function setPreferences(array $preferences): self
    {
        $prefs = $this->getPreferencesObject();
        $prefs->merge($preferences);

        $this->preferences = $prefs->toArray();
        $this->save();

        return $this;
    }

    /**
     * Reset preferences to defaults
     */
    public function resetPreferences(): self
    {
        $prefs = new UserPreferences;
        $this->preferences = $prefs->toArray();
        $this->save();

        return $this;
    }

    /**
     * Check if user has preference
     */
    public function hasPreference(string $key): bool
    {
        return $this->getPreferencesObject()->has($key);
    }

    /**
     * Remove preference
     */
    public function removePreference(string $key): self
    {
        $preferences = $this->getPreferencesObject();
        $preferences->remove($key);

        $this->preferences = json_encode($preferences->toArray());
        $this->save();

        return $this;
    }

    /**
     * Get formatted preference for display
     */
    public function getPreferenceDisplay(string $key): ?string
    {
        $value = $this->getPreference($key);

        return match ($key) {
            UserPreferences::KEY_THEME => is_string($value) ? ucfirst($value) : null,
            UserPreferences::KEY_LANGUAGE => is_string($value) ? strtoupper($value) : null,
            UserPreferences::KEY_EMAIL_FREQUENCY => is_string($value) ? (UserPreferences::AVAILABLE_EMAIL_FREQUENCIES[$value] ?? null) : null,
            UserPreferences::KEY_DATE_FORMAT => is_string($value) ? (UserPreferences::AVAILABLE_DATE_FORMATS[$value] ?? null) : null,
            UserPreferences::KEY_TIMEZONE => is_string($value) ? (UserPreferences::AVAILABLE_TIMEZONES[$value] ?? null) : null,
            default => is_scalar($value) ? (string) $value : null,
        };
    }

    /**
     * Apply user preferences to application
     */
    public function applyPreferences(): void
    {
        $prefs = $this->getPreferencesObject();

        // Set application locale
        app()->setLocale($prefs->getLanguage());

        // Set timezone for Carbon
        date_default_timezone_set($prefs->getTimezone());

        // Fire event for other systems
        event(new UserPreferencesApplied($this));
    }
}
