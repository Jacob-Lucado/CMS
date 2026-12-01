<?php

use App\Http\Controllers\Articles\ArticleController;
use App\Http\Controllers\Articles\WebsiteArticleCommentsController;
use App\Http\Controllers\Badge\BadgeController;
use App\Http\Controllers\Badge\BadgeGalleryController;
use App\Http\Controllers\Client\AirClientController;
use App\Http\Controllers\Client\ClientController;
use App\Http\Controllers\Community\CalendarController;
use App\Http\Controllers\Community\CatalogBrowserController;
use App\Http\Controllers\Community\CatalogPurchaseController;
use App\Http\Controllers\Community\ChangelogController;
use App\Http\Controllers\Community\DailyRewardController;
use App\Http\Controllers\Community\EventsController;
use App\Http\Controllers\Community\FriendsController;
use App\Http\Controllers\Community\FurniBrowserController;
use App\Http\Controllers\Community\GroupsController;
use App\Http\Controllers\Community\HallOfFameController;
use App\Http\Controllers\Community\HotelStatusController;
use App\Http\Controllers\Community\HubController;
use App\Http\Controllers\Community\LeaderboardController;
use App\Http\Controllers\Community\MusicChartsController;
use App\Http\Controllers\Community\OnlinePlayersController;
use App\Http\Controllers\Community\PhotosController;
use App\Http\Controllers\Community\PollsController;
use App\Http\Controllers\Community\RiddleController;
use App\Http\Controllers\Community\RoomBrowserController;
use App\Http\Controllers\Community\RoomMusicHistoryController;
use App\Http\Controllers\Community\Staff\StaffApplicationsController;
use App\Http\Controllers\Community\Staff\StaffController;
use App\Http\Controllers\Community\Staff\WebsiteTeamApplicationsController;
use App\Http\Controllers\Community\Staff\WebsiteTeamsController;
use App\Http\Controllers\Community\SuggestionsController;
use App\Http\Controllers\Community\TvPlaylistController;
use App\Http\Controllers\Community\WebsiteRareValuesController;
use App\Http\Controllers\Help\HelpCenterController;
use App\Http\Controllers\Help\TicketController;
use App\Http\Controllers\Help\TicketReplyController;
use App\Http\Controllers\Help\WebsiteRulesController;
use App\Http\Controllers\Home\HomeController as UserHomeController;
use App\Http\Controllers\Home\ItemController as HomeItemController;
use App\Http\Controllers\Home\MessageController as HomeMessageController;
use App\Http\Controllers\Home\RatingController as HomeRatingController;
use App\Http\Controllers\Home\ShopController as HomeShopController;
use App\Http\Controllers\Miscellaneous\HomeController;
use App\Http\Controllers\Miscellaneous\InstallationController;
use App\Http\Controllers\Miscellaneous\LocaleController;
use App\Http\Controllers\Miscellaneous\LogoGeneratorController;
use App\Http\Controllers\Miscellaneous\MaintenanceController;
use App\Http\Controllers\Miscellaneous\ThemeSwitchController;
use App\Http\Controllers\RadioController;
use App\Http\Controllers\Shop\ShopController;
use App\Http\Controllers\Shop\ShopVoucherController;
use App\Http\Controllers\Social\GameboardController;
use App\Http\Controllers\Social\KudosController;
use App\Http\Controllers\Social\MarketplaceController;
use App\Http\Controllers\Social\NotificationController;
use App\Http\Controllers\Social\OutfitController;
use App\Http\Controllers\Social\SocialController;
use App\Http\Controllers\User\AccountSettingsController;
use App\Http\Controllers\User\BannedController;
use App\Http\Controllers\User\DiscordAccountController;
use App\Http\Controllers\User\ForgotPasswordController;
use App\Http\Controllers\User\GuestAccountController;
use App\Http\Controllers\User\MeController;
use App\Http\Controllers\User\PasswordSettingsController;
use App\Http\Controllers\User\ReferralController;
use App\Http\Controllers\User\TwoFactorAuthenticationController;
use App\Http\Controllers\User\UserReferralController;
use App\Models\Social\WebsiteNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

// Language route
Route::get('/language/{locale}', LocaleController::class)->name('language.select');

// Installation routes
Route::prefix('installation')->controller(InstallationController::class)->group(function () {
    Route::get('/', 'index')->name('installation.index');
    Route::post('/start-installation', 'storeInstallationKey')->name('installation.start-installation');

    Route::middleware('installation.key')->group(function () {
        Route::get('/step/{step}', 'showStep')->whereNumber('step')->name('installation.show-step');
        Route::post('/restart-installation', 'restartInstallation')->name('installation.restart');
        Route::post('/previous-step', 'previousStep')->name('installation.previous-step');
        Route::post('/save-step', 'saveStepSettings')->name('installation.save-step');
        Route::post('/complete', 'completeInstallation')->name('installation.complete');
    });
});

// All routes within this group is protected by maintenance, ban and 2FA middleware
Route::middleware(['maintenance', 'check.ban', 'force.staff.2fa'])->group(function () {
    // Maintenance route
    Route::get('/maintenance', MaintenanceController::class)->name('maintenance.show');

    // Visitors can switch between the classic Atom site and LucadoOS.
    Route::get('/theme/{theme}', ThemeSwitchController::class)->name('theme.switch');

    // Banned route
    Route::get('/banned', BannedController::class)->name('banned.show');
    Route::post('/banned', [BannedController::class, 'appeal'])->middleware('throttle:3,60')->name('banned.appeal');

    // Exceptions to the 2FA check and must only be visited if not logged in.
    // The GET pages are deliberately unthrottled: visitors behind shared NAT
    // would otherwise 429 on the public homepage. The state-changing POST
    // endpoints keep tight per-minute limits.
    Route::middleware('guest')->withoutMiddleware('force.staff.2fa')->group(function () {
        Route::get('/login', static fn () => to_route('welcome'))->name('login');
        Route::get('/', HomeController::class)->name('welcome');

        Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');

        Route::get('/register/{user:referral_code}', UserReferralController::class)->name('register.referral');

        // One click into the hotel as a guest. The visit ends on its own a few hours later.
        Route::post('/guest', [GuestAccountController::class, 'store'])->middleware('throttle:6,1')->name('guest.store');

        // Password
        Route::get('forgot-password', ForgotPasswordController::class)->name('forgot.password.get');
        Route::get('reset-password/{token}', [ForgotPasswordController::class, 'showResetPassword'])->middleware('throttle:6,1')->name('reset.password.get');
    });

    // Discord sign-in, register and link. Signed out it signs in or registers; signed in it links.
    Route::withoutMiddleware('force.staff.2fa')->middleware('throttle:20,1')->group(function () {
        Route::get('/auth/discord', [DiscordAccountController::class, 'redirect'])->name('discord.redirect');
        Route::get('/auth/discord/callback', [DiscordAccountController::class, 'callback'])->name('discord.callback');
    });

    // Can only be accessed if logged in
    Route::middleware('auth')->group(function () {
        Route::prefix('radio')->controller(RadioController::class)->group(function () {
            Route::get('/', 'show')->name('radio.index');
            Route::get('/feed', 'feed')->middleware('throttle:60,1')->name('radio.feed');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('radio.store');
            Route::post('/shoutouts', 'shoutout')->middleware('throttle:20,1')->name('radio.shoutout');
            Route::delete('/shoutouts/{shoutout}', 'removeShoutout')->name('radio.shoutout.remove');
            Route::post('/on-air', 'onAir')->middleware('throttle:30,1')->name('radio.on-air');
            Route::post('/{entry}/approve', 'approve')->name('radio.approve');
            Route::post('/{entry}/reject', 'reject')->name('radio.reject');
            Route::delete('/{entry}', 'destroy')->name('radio.destroy');
        });

        Route::prefix('social')->as('social.')->controller(SocialController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::get('/feed', 'feed')->middleware('throttle:120,1')->name('feed');
            Route::get('/photos', 'photos')->middleware('throttle:120,1')->name('photos');
            Route::get('/users', 'users')->middleware('throttle:120,1')->name('users');
            Route::get('/comments', 'comments')->middleware('throttle:120,1')->name('comments');
            Route::post('/posts', 'store')->middleware('throttle:10,1')->name('posts.store');
            Route::delete('/posts/{post}', 'destroy')->name('posts.destroy');
            Route::post('/posts/{post}/report', 'report')->middleware('throttle:10,1')->name('posts.report');
            Route::post('/like', 'like')->middleware('throttle:60,1')->name('like');
            Route::post('/comments', 'comment')->middleware('throttle:20,1')->name('comments.store');
            Route::delete('/comments/{comment}', 'destroyComment')->name('comments.destroy');
            Route::post('/profile', 'updateProfile')->middleware('throttle:20,1')->name('profile');
            Route::get('/u/{user:username}', 'show')->name('user');
        });
        Route::prefix('outfits')->as('outfits.')->controller(OutfitController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
            Route::post('/{outfit}/vote', 'vote')->middleware('throttle:60,1')->name('vote');
        });
        Route::prefix('marketplace')->as('marketplace.')->controller(MarketplaceController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::get('/search', 'search')->middleware('throttle:60,1')->name('search');
            Route::get('/owners/{rare}', 'owners')->middleware('throttle:60,1')->name('owners');
        });
        Route::get('/gameboards', GameboardController::class)->name('gameboards.index');
        Route::post('/kudos', KudosController::class)->middleware('throttle:30,1')->name('kudos.store');

        Route::prefix('notifications')->as('notifications.')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'show')->name('index');
            Route::get('/feed', 'feed')->middleware('throttle:120,1')->name('feed');
            Route::post('/read', 'read')->middleware('throttle:60,1')->name('read');
            Route::delete('/', 'clear')->middleware('throttle:10,1')->name('clear');
        });

        // A guest keeps what it did by turning into a member here.
        Route::get('/guest/claim', [GuestAccountController::class, 'show'])->name('guest.claim');
        Route::post('/guest/claim', [GuestAccountController::class, 'claim'])->middleware('throttle:10,1')->name('guest.claim.store');

        Route::prefix('user')->group(function () {
            Route::get('/me', MeController::class)->name('me.show');
            Route::get('/balance', function () {
                $user = Auth::user();

                return response()->json([
                    'credits' => (int) $user->fresh()->credits,
                    'duckets' => $user->currency('duckets'),
                    'diamonds' => $user->currency('diamonds'),
                    'unread' => WebsiteNotification::query()->where('user_id', $user->id)->whereNull('read_at')->count(),
                ])->header('Cache-Control', 'no-store');
            })->middleware('throttle:60,1')->name('me.balance');
            Route::post('/claim/referral-reward', ReferralController::class)
                ->middleware('throttle:5,1')
                ->name('claim.referral-reward');

            // User settings routes
            Route::prefix('settings')->group(function () {
                Route::get('/account', [AccountSettingsController::class, 'edit'])->name('settings.account.show');
                Route::put('/account', [AccountSettingsController::class, 'update'])->middleware('throttle:current-password')->name('settings.account.update');

                Route::get('/password', [PasswordSettingsController::class, 'edit'])->name('settings.password.show');
                Route::put('/password', [PasswordSettingsController::class, 'update'])->middleware('throttle:current-password')->name('settings.password.update');

                Route::get('/export', [AccountSettingsController::class, 'export'])->middleware('throttle:5,1')->name('settings.export');

                Route::get('/session-logs', [AccountSettingsController::class, 'sessionLogs'])->name('settings.session-logs');

                Route::get('/two-factor', [TwoFactorAuthenticationController::class, 'index'])->name('settings.two-factor');

                Route::delete('/discord', [DiscordAccountController::class, 'destroy'])->middleware('throttle:10,1')->name('settings.discord.destroy');

            });
        });

        // Drawbadge
        Route::get('/draw-badge', [BadgeController::class, 'show'])->name('draw-badge');
        Route::post('/buy-badge', [BadgeController::class, 'buy'])->name('badge.buy')->middleware('throttle:10,1');

        // Homes
        Route::prefix('home')->as('home.')->group(function () {
            Route::get('/{user:username}', [UserHomeController::class, 'show'])->name('show')->withoutMiddleware('auth');
            Route::get('/{user:username}/placed-items', [UserHomeController::class, 'getPlacedItems'])->name('placed-items')->withoutMiddleware('auth');
            Route::get('/{user:username}/widget-content/{homeItem}', [HomeItemController::class, 'getWidgetContent'])->name('widget-content')->scopeBindings()->withoutMiddleware('auth');

            Route::post('/{user:username}/save', [UserHomeController::class, 'save'])->name('save')->middleware('throttle:10,1');
            Route::post('/{user:username}/buy-item', [HomeItemController::class, 'store'])->name('buy-item')->middleware('throttle:30,1');
            Route::post('/{user:username}/rating', [HomeRatingController::class, 'store'])->name('rating')->middleware('throttle:10,1');
            Route::post('/{user:username}/message', [HomeMessageController::class, 'store'])->name('message')->middleware('throttle:10,1');

            // Shop & Inventory API
            Route::prefix('shop')->as('shop.')->group(function () {
                Route::get('/categories', [HomeShopController::class, 'categories'])->name('categories');
                Route::get('/category/{category}/items', [HomeShopController::class, 'itemsByCategory'])->name('category-items');
                Route::get('/type/{type}/items', [HomeShopController::class, 'itemsByType'])->name('type-items');
                Route::get('/balance', [HomeShopController::class, 'balance'])->name('balance');
            });

            Route::get('/{user:username}/inventory', [HomeShopController::class, 'inventory'])->name('inventory');
        });

        // Community routes
        Route::prefix('community')->group(function () {
            // Reads the emulator's camera storage, so it redirects on drivers
            // that persist no photos.
            Route::get('/photos', PhotosController::class)->name('photos.index');

            // Allowed to be visited without being logged in
            Route::withoutMiddleware('auth')->group(function () {
                Route::get('/articles', [ArticleController::class, 'index'])->name('article.index');
                Route::get('/article/{article:slug}', [ArticleController::class, 'show'])->name('article.show');
            });

            Route::get('/staff', StaffController::class)->name('staff.index');
            Route::get('/teams', WebsiteTeamsController::class)->name('teams.index');

            Route::get('/staff-applications', [StaffApplicationsController::class, 'index'])->name('staff-applications.index');
            Route::get('/staff-applications/{position}', [StaffApplicationsController::class, 'show'])->name('staff-applications.show');
            Route::post('/staff-applications/{position}', [StaffApplicationsController::class, 'store'])->name('staff-applications.store');

            Route::get('/team-applications', [WebsiteTeamApplicationsController::class, 'index'])->name('team-applications.index');
            Route::get('/team-applications/{position}', [WebsiteTeamApplicationsController::class, 'show'])->name('team-applications.show');
            Route::post('/team-applications/{position}', [WebsiteTeamApplicationsController::class, 'store'])->name('team-applications.store');

            Route::post('/article/{article:slug}/comment', [WebsiteArticleCommentsController::class, 'store'])->name('article.comment.store')->middleware('throttle:10,1');
            Route::delete('/article/{comment}/comment', [WebsiteArticleCommentsController::class, 'destroy'])->name('article.comment.destroy');
            Route::post('/article/{article:slug}/toggle-reaction', [ArticleController::class, 'toggleReaction'])
                ->name('article.toggle-reaction')
                ->middleware('throttle:30,1');
        });

        // Leaderboard routes
        Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard.index');
        Route::get('/music', MusicChartsController::class)->name('music.index');
        Route::get('/music/rooms/{roomId}', RoomMusicHistoryController::class)->whereNumber('roomId')->name('music.room');

        // Room browser and events
        Route::get('/rooms', RoomBrowserController::class)->name('rooms.index');
        Route::get('/events', EventsController::class)->name('events.index');
        Route::get('/online', OnlinePlayersController::class)->name('online.index');
        Route::get('/status', HotelStatusController::class)->name('status.index');
        Route::middleware('auth')->group(function () {
            Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
            Route::post('/calendar/{day}', [CalendarController::class, 'open'])->whereNumber('day')->middleware('throttle:10,1')->name('calendar.open');
        });
        Route::prefix('groups')->as('groups.')->controller(GroupsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{group}', 'show')->whereNumber('group')->name('show');
            Route::get('/{group}/threads/{thread}', 'thread')->whereNumber(['group', 'thread'])->name('thread');
            Route::middleware('auth')->group(function () {
                Route::post('/{group}/threads', 'storeThread')->whereNumber('group')->middleware('throttle:10,1')->name('threads.store');
                Route::post('/{group}/threads/{thread}', 'reply')->whereNumber(['group', 'thread'])->middleware('throttle:10,1')->name('threads.reply');
                Route::post('/{group}/threads/{thread}/moderate', 'moderate')->whereNumber(['group', 'thread'])->middleware('throttle:30,1')->name('threads.moderate');
            });
        });
        Route::middleware('auth')->prefix('friends')->as('friends.')->controller(FriendsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
            Route::post('/{user}/accept', 'accept')->whereNumber('user')->middleware('throttle:30,1')->name('accept');
            Route::post('/{user}/decline', 'decline')->whereNumber('user')->middleware('throttle:30,1')->name('decline');
            Route::delete('/{user}', 'destroy')->whereNumber('user')->middleware('throttle:30,1')->name('destroy');
        });
        Route::get('/tv', [TvPlaylistController::class, 'index'])->name('tv.index');
        Route::post('/tv', [TvPlaylistController::class, 'store'])->middleware(['auth', 'throttle:5,60'])->name('tv.store');
        Route::delete('/tv/{entry}', [TvPlaylistController::class, 'destroy'])->whereNumber('entry')->middleware('auth')->name('tv.destroy');
        Route::get('/furni', FurniBrowserController::class)->name('furni.index');
        Route::get('/polls', [PollsController::class, 'index'])->name('polls.index');
        Route::post('/polls/{poll}/vote', [PollsController::class, 'vote'])->middleware(['auth', 'throttle:30,1'])->name('polls.vote');
        Route::get('/changelog', ChangelogController::class)->name('changelog.index');
        Route::get('/riddle', [RiddleController::class, 'show'])->name('riddle.show');
        Route::post('/riddle', [RiddleController::class, 'answer'])->middleware(['auth', 'throttle:10,1'])->name('riddle.answer');
        Route::get('/suggestions', [SuggestionsController::class, 'index'])->name('suggestions.index');
        Route::post('/suggestions', [SuggestionsController::class, 'store'])->middleware(['auth', 'throttle:5,10'])->name('suggestions.store');
        Route::post('/suggestions/{suggestion}/vote', [SuggestionsController::class, 'vote'])->middleware(['auth', 'throttle:60,1'])->name('suggestions.vote');
        Route::get('/hall-of-fame', HallOfFameController::class)->name('hall-of-fame.index');
        Route::get('/client-hub', [HubController::class, 'show'])->middleware('auth')->name('client-hub.show');
        Route::post('/client-hub/daily', [HubController::class, 'claim'])->middleware(['auth', 'throttle:10,1'])->name('client-hub.daily');
        Route::post('/client-hub/riddle', [HubController::class, 'answer'])->middleware(['auth', 'throttle:10,1'])->name('client-hub.riddle');
        Route::post('/client-hub/poll', [HubController::class, 'vote'])->middleware(['auth', 'throttle:10,1'])->name('client-hub.poll');
        Route::get('/client-hub/values', [HubController::class, 'values'])->middleware(['auth', 'throttle:60,1'])->name('client-hub.values');
        Route::get('/catalog', CatalogBrowserController::class)->name('catalog.index');
        Route::post('/catalog/offers/{offer}/buy', CatalogPurchaseController::class)->whereNumber('offer')->middleware(['auth', 'throttle:20,1'])->name('catalog.buy');
        Route::get('/daily-reward', [DailyRewardController::class, 'show'])->middleware('auth')->name('daily-reward.show');
        Route::post('/daily-reward', [DailyRewardController::class, 'claim'])->middleware(['auth', 'throttle:10,1'])->name('daily-reward.claim');
        Route::post('/events/{event}/going', [EventsController::class, 'toggle'])->middleware('auth')->name('events.going');

        // Shop routes
        Route::prefix('shop')->group(function () {
            Route::get('/{category:slug?}', ShopController::class)->name('shop.index');

            Route::post('/purchase-package/{package}', [ShopController::class, 'purchasePackage'])->name('shop.buy-package')->middleware('throttle:10,1');
            Route::post('/voucher', ShopVoucherController::class)->name('shop.use-voucher')->middleware('throttle:5,1');
        });

        // Help center
        Route::prefix('help-center')->as('help-center.')->withoutMiddleware('check.ban')->group(function () {
            Route::get('/', HelpCenterController::class)->name('index');

            Route::prefix('tickets')->as('ticket.')->group(function () {
                Route::get('/create', [TicketController::class, 'create'])->name('create');
                Route::post('/store', [TicketController::class, 'store'])->name('store')->middleware('throttle:10,1');

                Route::get('/show/{ticket}', [TicketController::class, 'show'])->name('show');
                Route::get('/edit/{ticket}', [TicketController::class, 'edit'])->name('edit');
                Route::put('/edit/{ticket}', [TicketController::class, 'update'])->name('update');
                Route::delete('/delete/{ticket}', [TicketController::class, 'destroy'])->name('destroy');

                Route::put('/toggle-status/{ticket}', [TicketController::class, 'toggleTicketStatus'])->name('toggle-status');

                Route::post('/reply/{ticket}/store', [TicketReplyController::class, 'store'])->name('reply.store')->middleware('throttle:10,1');
                Route::delete('/reply/{reply}/delete', [TicketReplyController::class, 'destroy'])->name('reply.destroy');

                // All open tickets
                Route::get('/all', [TicketController::class, 'index'])->name('index');
            });

            // Rules
            Route::get('/rules', WebsiteRulesController::class)->name('rules.index')->withoutMiddleware('auth');
            Route::get('/badges', BadgeGalleryController::class)->name('badges.index')->withoutMiddleware('auth');
        });

        // Paypal routes

        // Rare values routes - reads the emulator's furniture schema, so only
        // available on drivers that support it.
        Route::middleware('emulator.feature:rare-values')->group(function () {
            Route::get('/values', [WebsiteRareValuesController::class, 'index'])->name('values.index');
            Route::post('/values/search', [WebsiteRareValuesController::class, 'search'])->name('values.search');
            Route::get('/values/category/{category}', [WebsiteRareValuesController::class, 'category'])->name('values.category');
            Route::get('/values/{value}', [WebsiteRareValuesController::class, 'value'])->name('values.value');
        });

        // Client route
        Route::prefix('game')->middleware(['findretros.redirect', 'vpn.checker'])->group(function () {
            Route::get('/nitro', ClientController::class)->name('nitro-client')->defaults('client', 'nitro');
            Route::get('/flash', ClientController::class)->name('flash-client')->defaults('client', 'flash');
            Route::get('/air', AirClientController::class)->name('air-client')->middleware('throttle:10,1');
        });

        // Logo generator
        Route::get('/logo-generator', [LogoGeneratorController::class, 'index'])->name('logo-generator.index');
        Route::post('/logo-generator', [LogoGeneratorController::class, 'store'])->name('store.generated-logo');
    });
});
