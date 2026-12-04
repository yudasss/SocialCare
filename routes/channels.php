<?php

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Private Channel User: Notifikasi personal pengguna (status donasi, verifikasi bansos)
Broadcast::channel('App.Models.User.{id}', function (User $user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function (User $user, $id) {
    return (int) $user->id === (int) $id;
});

// Private Channel Organization: Operasional yayasan (donasi masuk, pendaftaran mustahik, pengaduan baru)
Broadcast::channel('organization.{orgId}', function (User $user, $orgId) {
    if ($user->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value) || $user->isSuperAdmin()) {
        return true;
    }

    return (int) $user->organization_id === (int) $orgId;
});

// Private Channel Platform & Admin Global: Super Admin Platform (pengaduan eskalasi, registrasi yayasan, audit alert)
Broadcast::channel('platform', function (User $user) {
    return $user->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value) || $user->isSuperAdmin();
});

Broadcast::channel('admin.global', function (User $user) {
    return $user->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value) || $user->isSuperAdmin();
});

// Private Channel Distribution: Relawan lapangan & staf terkait
Broadcast::channel('distribution.{distId}', function (User $user, $distId) {
    if ($user->hasRole(RoleEnum::SUPER_ADMIN_PLATFORM->value) || $user->isSuperAdmin()) {
        return true;
    }

    $dist = \App\Models\AssistanceDistribution::find($distId);
    if (! $dist) {
        return false;
    }

    if ($user->hasRole(RoleEnum::RELAWAN->value)) {
        return (int) $dist->officer_id === (int) $user->id;
    }

    return (int) $user->organization_id === (int) $dist->organization_id;
});
