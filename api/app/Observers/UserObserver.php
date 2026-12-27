<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Account\AccountMailing;
use App\Services\Canals\CanalContacts;
use App\Services\Canals\CanalOwnerAccounts;
use App\Services\SystemLog\Recorder;
use App\Services\Users\PersonalCanalProvisioner;

class UserObserver
{
    /**
     * Handle the User "created" event.
     */
    public function created(User $user): void
    {
        if ($user->isSystemAccount()) {
            return;
        }

        // Účty vznikajú na viacerých miestach (overenie registrácie, Google,
        // Facebook, admin) — observer ich zachytí všetky naraz.
        Recorder::info('auth', 'registered', 'Nový účet ('.($user->registered_via ?: 'local').')',
            status: 'ok',
            recipient: $user->email,
            userId: $user->id,
            ip: app()->runningInConsole() ? null : request()->ip(),
        );

        if ($user->email_verified_at !== null) {
            $this->ensureVerifiedCanal($user);
            app(CanalContacts::class)->attach($user);
        }

        app(AccountMailing::class)->syncContact($user->email);
    }

    /**
     * Handle the User "updated" event.
     */
    public function updated(User $user): void
    {
        if ($user->isSystemAccount()) {
            return;
        }

        // Nová adresa účtu nahradí starú v jeho kanáloch (CanalOwnerAccounts).
        if ($user->wasChanged('email')) {
            app(CanalOwnerAccounts::class)->emailChanged($user, $user->getOriginal('email'));
        }

        $wasUnverified = $user->getOriginal('email_verified_at') === null;
        if ($wasUnverified && $user->email_verified_at !== null) {
            $created = app(PersonalCanalProvisioner::class)->ensureFor($user);

            // Účet z prihlášky / správy dostal kanál ešte neoverený — teraz
            // je jeho adresa overená aj v kanáloch, ktoré vlastní.
            app(CanalOwnerAccounts::class)->verified($user, except: $created);
        }

        // Kanály, ktoré túto adresu nahrali medzi kontakty.
        if ($user->wasChanged(['email', 'email_verified_at'])) {
            app(CanalContacts::class)->attach($user);
        }

        // Adresár v Accounte: štítky `user`/`verified` (pri zmene adresy aj
        // stará adresa, ktorá o účet prišla).
        if ($user->wasChanged(['email', 'email_verified_at'])) {
            $mailing = app(AccountMailing::class);
            $mailing->syncContact($user->email);

            if ($user->wasChanged('email')) {
                $mailing->syncContact($user->getOriginal('email'));
            }
        }
    }

    public function deleted(User $user): void
    {
        if ($user->isSystemAccount()) {
            return;
        }

        // Pri trvalom zmazaní členstvá zmizli spolu s účtom — niet čo prispôsobiť.
        if (! $user->isForceDeleting()) {
            app(CanalOwnerAccounts::class)->deleted($user);
        }

        app(AccountMailing::class)->syncContact($user->email);
    }

    public function restored(User $user): void
    {
        if ($user->isSystemAccount()) {
            return;
        }

        app(CanalOwnerAccounts::class)->restored($user);
        app(AccountMailing::class)->syncContact($user->email);
    }

    protected function ensureVerifiedCanal(User $user): void
    {
        app(PersonalCanalProvisioner::class)->ensureFor($user);
    }
}
