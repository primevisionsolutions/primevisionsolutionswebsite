<?php

declare(strict_types=1);

use App\Account\AccountModule;
use App\Activity\ActivityModule;
use App\Blog\BlogModule;
use App\Career\CareerModule;
use App\Catalog\CatalogModule;
use App\Chatbot\ChatbotModule;
use App\Content\ContentModule;
use App\Dashboard\DashboardModule;
use App\Lead\LeadModule;
use App\Localization\LocalizationModule;
use App\Media\MediaModule;
use App\Newsletter\NewsletterModule;
use App\Page\PageModule;
use App\Portfolio\PortfolioModule;
use App\Seo\SeoModule;
use App\Settings\SettingsModule;
use App\Shared\SharedModule;

return [
    SharedModule::class,
    LocalizationModule::class,
    SettingsModule::class,
    MediaModule::class,
    AccountModule::class,
    ActivityModule::class,
    CatalogModule::class,
    ContentModule::class,
    SeoModule::class,
    BlogModule::class,
    PortfolioModule::class,
    PageModule::class,
    LeadModule::class,
    CareerModule::class,
    NewsletterModule::class,
    ChatbotModule::class,
    DashboardModule::class,
];
