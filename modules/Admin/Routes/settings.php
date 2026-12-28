<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Admin\Setting\Livewire\BusinessSettingsForm;
use Modules\Admin\Setting\Livewire\MailSettingsForm;
use Modules\Admin\Setting\Livewire\ReviewSettingsForm;
use Modules\Admin\Setting\Livewire\SeoSettingsForm;
use Modules\Admin\Setting\Livewire\SystemSettings;
use Modules\Admin\WhatsApp\Livewire\WhatsAppPage;

/*
 * Menu 11 — where each operational setting lives, read-only. No
 * settings table: three of the four already have an owner and the
 * fourth, tax, has no column to configure.
 *
 * Mail is the exception that writes: the SMTP account is an operations
 * detail that carries no money, and login codes ride on it, so an
 * operator owns it from here rather than over SSH. Why that is a
 * different answer from the gateway keys is argued in the
 * create_mail_settings_table migration.
 *
 * Required inside the guarded group of web.php, so the admin prefix, name
 * and middleware apply.
 */
Route::prefix('settings')->name('setting.')->group(function (): void {
    Route::get('/', SystemSettings::class)->name('index');
    Route::get('mail', MailSettingsForm::class)->name('mail');
    Route::get('reviews', ReviewSettingsForm::class)->name('reviews');
    Route::get('business', BusinessSettingsForm::class)->name('business');
    // The home page's title, description and keywords for Google.
    Route::get('seo', SeoSettingsForm::class)->name('seo');
    // Engine address and key come from .env only; this page never edits them.
    Route::get('whatsapp', WhatsAppPage::class)->name('whatsapp');
});
