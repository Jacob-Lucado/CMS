<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Models\Articles\WebsiteArticleComment;
use App\Models\BanAppeal;
use App\Models\ChangelogEntry;
use App\Models\Community\RareValue\WebsiteRareValue;
use App\Models\Community\RareValue\WebsiteRareValueCategory;
use App\Models\FeaturedRoom;
use App\Models\HallOfFameEntry;
use App\Models\Help\WebsiteHelpCenterTicket;
use App\Models\Help\WebsiteHelpCenterTicketReply;
use App\Models\Help\WebsiteRule;
use App\Models\Help\WebsiteRuleCategory;
use App\Models\Miscellaneous\WebsiteBetaCode;
use App\Models\Miscellaneous\WebsiteIpBlacklist;
use App\Models\Miscellaneous\WebsiteIpWhitelist;
use App\Models\Shop\WebsitePaypalTransaction;
use App\Models\Shop\WebsiteShopPurchase;
use App\Models\Shop\WebsiteSquarePayment;
use App\Models\Suggestion;
use App\Models\TradeLog;
use App\Models\User\Referral;
use App\Models\WebsiteEvent;
use App\Models\WebsitePoll;
use App\Models\WebsiteRiddle;
use App\Policies\ActivityPolicy;
use App\Policies\ContentManagerPolicy;
use App\Policies\PaymentRecordPolicy;
use App\Policies\SecurityManagerPolicy;
use App\Policies\WebsiteArticleCommentPolicy;
use App\Policies\WebsiteEventPolicy;
use App\Policies\WebsiteHelpCenterTicketPolicy;
use App\Policies\WebsiteHelpCenterTicketReplyPolicy;
use App\Support\FrontendUrls;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Session\Middleware\AuthenticateSession;
use Spatie\Activitylog\Models\Activity;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Activity::class => ActivityPolicy::class,
        WebsiteEvent::class => WebsiteEventPolicy::class,
        WebsiteArticleComment::class => WebsiteArticleCommentPolicy::class,
        WebsiteHelpCenterTicket::class => WebsiteHelpCenterTicketPolicy::class,
        WebsiteHelpCenterTicketReply::class => WebsiteHelpCenterTicketReplyPolicy::class,
        WebsiteRuleCategory::class => ContentManagerPolicy::class,
        WebsiteRule::class => ContentManagerPolicy::class,
        WebsiteRareValueCategory::class => ContentManagerPolicy::class,
        WebsiteRareValue::class => ContentManagerPolicy::class,
        WebsiteBetaCode::class => SecurityManagerPolicy::class,
        WebsiteIpBlacklist::class => SecurityManagerPolicy::class,
        WebsiteIpWhitelist::class => SecurityManagerPolicy::class,
        BanAppeal::class => SecurityManagerPolicy::class,
        TradeLog::class => SecurityManagerPolicy::class,
        FeaturedRoom::class => WebsiteEventPolicy::class,
        WebsitePoll::class => WebsiteEventPolicy::class,
        HallOfFameEntry::class => WebsiteEventPolicy::class,
        Suggestion::class => WebsiteEventPolicy::class,
        WebsiteRiddle::class => WebsiteEventPolicy::class,
        ChangelogEntry::class => ContentManagerPolicy::class,
        WebsiteSquarePayment::class => PaymentRecordPolicy::class,
        WebsitePaypalTransaction::class => PaymentRecordPolicy::class,
        WebsiteShopPurchase::class => PaymentRecordPolicy::class,
        Referral::class => PaymentRecordPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        AuthenticateSession::redirectUsing(fn (): string => app(FrontendUrls::class)->route('login'));
    }
}
