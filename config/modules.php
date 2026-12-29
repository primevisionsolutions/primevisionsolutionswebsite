<?php

declare(strict_types=1);

use App\Activity\ActivityModule;
use App\Catalog\CatalogModule;
use App\Chatbot\ChatbotModule;
use App\Content\ContentModule;
use App\Localization\LocalizationModule;
use App\Media\MediaModule;
use App\Settings\SettingsModule;
use App\Shared\SharedModule;

return [
    SharedModule::class,
    LocalizationModule::class,
    SettingsModule::class,
    MediaModule::class,
    ActivityModule::class,
    CatalogModule::class,
    ContentModule::class,
    ChatbotModule::class,
];
