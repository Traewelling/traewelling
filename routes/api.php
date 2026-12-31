<?php

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

use App\Http\Controllers\API\ChangelogController;
use App\Http\Controllers\API\v1\AdminActivityController;
use App\Http\Controllers\API\v1\AdminEventController;
use App\Http\Controllers\API\v1\AdminEventSuggestionController;
use App\Http\Controllers\API\v1\AdminStatusController;
use App\Http\Controllers\API\v1\AdminTripController;
use App\Http\Controllers\API\v1\AdminUserController;
use App\Http\Controllers\API\v1\AlertController;
use App\Http\Controllers\API\v1\ApplicationController;
use App\Http\Controllers\API\v1\AuthController as v1Auth;
use App\Http\Controllers\API\v1\CommunityController;
use App\Http\Controllers\API\v1\ConfigurationInfoController;
use App\Http\Controllers\API\v1\EventController;
use App\Http\Controllers\API\v1\ExportController;
use App\Http\Controllers\API\v1\FollowController;
use App\Http\Controllers\API\v1\HomeStationController;
use App\Http\Controllers\API\v1\IcsController;
use App\Http\Controllers\API\v1\LikesController;
use App\Http\Controllers\API\v1\MotisSourceController;
use App\Http\Controllers\API\v1\NotificationsController;
use App\Http\Controllers\API\v1\OperatorController;
use App\Http\Controllers\API\v1\PrivacyPolicyController;
use App\Http\Controllers\API\v1\ReportController;
use App\Http\Controllers\API\v1\RouteMapController;
use App\Http\Controllers\API\v1\RouteSegmentController;
use App\Http\Controllers\API\v1\SessionController;
use App\Http\Controllers\API\v1\SettingsController;
use App\Http\Controllers\API\v1\SocialController;
use App\Http\Controllers\API\v1\StationController;
use App\Http\Controllers\API\v1\StationIdentifierController;
use App\Http\Controllers\API\v1\StatisticsController;
use App\Http\Controllers\API\v1\StatusController;
use App\Http\Controllers\API\v1\StatusTagController;
use App\Http\Controllers\API\v1\TicketController;
use App\Http\Controllers\API\v1\TokenController;
use App\Http\Controllers\API\v1\TransportController;
use App\Http\Controllers\API\v1\TripController;
use App\Http\Controllers\API\v1\TripStopoverController;
use App\Http\Controllers\API\v1\TrustedUserController;
use App\Http\Controllers\API\v1\UserController;
use App\Http\Controllers\API\v1\WebhookController;
use App\Http\Controllers\API\v2\NotificationsController as NotificationsV2Controller;
use App\Http\Controllers\API\v2\OperatorController as OperatorV2Controller;
use App\Http\Controllers\API\v2\StatusController as StatusV2Controller;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'v1', 'middleware' => ['return-json']], static function () {
    Route::group(['prefix' => 'auth'], function () {
        Route::group(['middleware' => 'auth:api'], static function () {
            Route::post('logout', [v1Auth::class, 'logout']);
            Route::get('user', [v1Auth::class, 'user']);
        });
    });

    Route::group(['prefix' => 'app'], function () {
        Route::get('configuration', [ConfigurationInfoController::class, 'getConfigurationInfo'])
            ->name('api.v1.getConfigurationInfo');
        Route::get('changelog', [ChangelogController::class, 'getChangelog']);
    });

    Route::get('motis-sources', [MotisSourceController::class, 'index']);

    Route::prefix('privacy-policies')->group(static function () {
        Route::get('current', [PrivacyPolicyController::class, 'getPrivacyPolicy'])->name('api.v1.getPrivacyPolicy');
        Route::put('{id}/acceptance', [PrivacyPolicyController::class, 'accept'])
            ->middleware('auth:api')
            ->withoutMiddleware('privacy-policy');
    });

    Route::group(['middleware' => ['auth:api', 'privacy-policy']], static function () {
        Route::post('event', [EventController::class, 'suggest'])->middleware(['scope:write-event-suggestions']);
        Route::get('leaderboard/friends', [StatisticsController::class, 'leaderboardFriends'])
            ->middleware(['scope:read-statistics']);
        Route::group(['middleware' => ['scope:read-statuses']], static function () {
            Route::get('dashboard', [StatusController::class, 'getDashboard']);
            Route::get('dashboard/future', [StatusController::class, 'getFutureCheckins']);
        });
        Route::group(['middleware' => ['scope:write-statuses']], static function () {
            Route::delete('status/{id}', [StatusController::class, 'destroy']);
            Route::put('status/{id}', [StatusController::class, 'update']);
            Route::put('statuses/{id}/tickets', [StatusController::class, 'assignTicket']);
            Route::post('status/{statusId}/tags', [StatusTagController::class, 'store']);
            Route::put('status/{statusId}/tags/{tagKey}', [StatusTagController::class, 'update']);
            Route::delete('status/{statusId}/tags/{tagKey}', [StatusTagController::class, 'destroy']);
            Route::get('tags/suggestions', [StatusTagController::class, 'suggestions']);
        });
        Route::group(['middleware' => ['scope:write-likes']], static function () {
            Route::post('status/{id}/like', [LikesController::class, 'create']);
            Route::delete('status/{id}/like', [LikesController::class, 'destroy']);
        });
        Route::group(['prefix' => 'notifications'], static function () {
            Route::group(['middleware' => ['scope:read-notifications']], static function () {
                Route::get('/', [NotificationsController::class, 'listNotifications']);
                Route::get('/unread/count', [NotificationsController::class, 'getUnreadCount']);
            });
            Route::group(['middleware' => ['scope:write-notifications']], static function () {
                Route::put('read/all', [NotificationsController::class, 'markAllAsRead']);
                Route::put('read/{id}', [NotificationsController::class, 'markAsRead']);
                Route::put('unread/{id}', [NotificationsController::class, 'markAsUnread']);
                Route::delete('{id}', [NotificationsController::class, 'destroy']);
            });
        });
        Route::group(['prefix' => 'trains', 'middleware' => ['scope:write-statuses']], static function () { // TODO: rename from "trains" -> we have more then trains...
            Route::get('trip', [TransportController::class, 'getTrip']);
            Route::post('checkin', [TransportController::class, 'create'])->name('checkin');
            Route::group(['prefix' => 'station'], static function () {
                Route::get('nearby', [TransportController::class, 'getNextStationByCoordinates']);
                Route::get('autocomplete/{query}', [TransportController::class, 'getTrainStationAutocomplete']);
                Route::get('history', [TransportController::class, 'getTrainStationHistory']);
            });
        });

        Route::prefix('station')->middleware(['scope:write-statuses'])->group(static function () {
            Route::delete('/home', [HomeStationController::class, 'deleteHome']);
            Route::put('/{id}/home', [HomeStationController::class, 'setHome']);
            Route::get('/{id}/departures', [TransportController::class, 'getDepartures'])->whereNumber('id');
        });

        Route::get('route-map', [RouteMapController::class, 'show'])->middleware(['scope:read-statistics']);

        Route::group(['prefix' => 'statistics', 'middleware' => 'scope:read-statistics'], static function () {
            Route::get('/', [StatisticsController::class, 'getPersonalStatistics']);
            Route::get('/global', [StatisticsController::class, 'getGlobalStatistics']);
            Route::get('/daily/{date}', [StatisticsController::class, 'getPersonalDailyStatistics']);
            Route::get('/overview', [StatisticsController::class, 'getOverview']);
            Route::get('/history', [StatisticsController::class, 'getHistory']);
            Route::get('/favorites', [StatisticsController::class, 'getFavorites']);
            Route::get('/records', [StatisticsController::class, 'getRecords']);
            Route::get('/events', [StatisticsController::class, 'getEvents']);
        });
        Route::group(['prefix' => 'export', 'middleware' => 'scope:write-exports'], static function () {
            Route::post('statuses', [ExportController::class, 'generateStatusExport']); // TODO: undocumented endpoint - document when stable
            Route::post('gdpr', [ExportController::class, 'requestGdprExport']);        // TODO: undocumented endpoint - document when stable
        });
        Route::group(['prefix' => 'user'], static function () {
            Route::group(['middleware' => ['scope:write-follows']], static function () {
                Route::post('/{userId}/follow', [FollowController::class, 'createFollow']);
                Route::delete('/{userId}/follow', [FollowController::class, 'destroyFollow']);
            });
            Route::group(['middleware' => ['scope:write-blocks']], static function () {
                Route::post('/{userId}/block', [UserController::class, 'createBlock']);
                Route::delete('/{userId}/block', [UserController::class, 'destroyBlock']);
                Route::post('/{userId}/mute', [UserController::class, 'createMute']);
                Route::delete('/{userId}/mute', [UserController::class, 'destroyMute']);
            });
            Route::get('search/{query}', [UserController::class, 'search'])->middleware(['scope:read-search']);
            Route::get('search', [UserController::class, 'searchByParameters'])->middleware(['scope:read-search']);
            Route::get('statuses/active', [StatusController::class, 'getActiveStatus'])
                ->middleware(['scope:read-statuses']);
        });
        Route::group(['prefix' => 'settings'], static function () {
            Route::get('profile', [SettingsController::class, 'getProfileSettings'])
                ->middleware(['scope:read-settings']);
            Route::put('profile', [SettingsController::class, 'updateSettings'])
                ->middleware(['scope:write-settings-profile']);
            Route::delete('profile-picture/{userUuid?}', [SettingsController::class, 'deleteProfilePicture'])
                ->whereUuid('userUuid')
                ->middleware(['scope:write-settings-profile-picture']);
            Route::post('profile-picture', [SettingsController::class, 'uploadProfilePicture'])
                ->middleware(['scope:write-settings-profile-picture']);
            Route::post('profile-picture/mastodon', [SettingsController::class, 'importProfilePictureFromMastodon'])
                ->middleware(['scope:write-settings-profile-picture']);
            Route::put('email', [SettingsController::class, 'updateMail'])
                ->middleware(['scope:write-settings-mail']);
            Route::post('email/verification', [SettingsController::class, 'resendMail'])
                ->middleware(['scope:write-settings-mail']);
            Route::put('password', [SettingsController::class, 'updatePassword'])
                ->middleware(['personal-token']);

            Route::delete('account', [UserController::class, 'deleteAccount'])
                ->middleware(['personal-token'])
                ->withoutMiddleware('privacy-policy');
        });

        Route::group(['prefix' => 'security'], static function () {
            Route::delete('/social', [SocialController::class, 'destroyProvider'])
                ->middleware(['scope:extra-write-password']);

            Route::group(['middleware' => ['scope:extra-terminate-sessions']], static function () {
                Route::get('sessions', [SessionController::class, 'index']);
                Route::delete('sessions', [SessionController::class, 'deleteAllSessions']);
                Route::post('tokens', [TokenController::class, 'createToken'])->middleware('personal-token');
                Route::get('tokens', [TokenController::class, 'index']);
                Route::delete('tokens', [TokenController::class, 'revokeAllTokens']);
                Route::delete('tokens/{tokenId}', [TokenController::class, 'revokeToken']);
            });
        });

        Route::group(['prefix' => 'ics-tokens', 'middleware' => ['scope:write-settings-calendar']], static function () {
            Route::get('/', [IcsController::class, 'getIcsTokens']);
            Route::post('/', [IcsController::class, 'createIcsToken']);
            Route::delete('/{tokenId}', [IcsController::class, 'revokeIcsToken']);
        });

        Route::apiResource('webhooks', WebhookController::class)->only(['index', 'show', 'destroy']);

        Route::get('applications/{clientId}/webhook-stats', [ApplicationController::class, 'webhookStats'])
            ->name('api.applications.webhook-stats');

        Route::middleware('personal-token')->group(function () {
            Route::get('applications', [ApplicationController::class, 'index'])->name('api.applications.index');
            Route::post('applications', [ApplicationController::class, 'store'])->name('api.applications.store');
            Route::put('applications/{clientId}', [ApplicationController::class, 'update'])->name('api.applications.update');
            Route::delete('applications/{clientId}', [ApplicationController::class, 'destroy'])->name('api.applications.destroy');
        });

        Route::apiResource('station', StationController::class) // TODO: rename to "stations" when stable
            ->middlewareFor(['store', 'update', 'destroy'], 'personal-token');
        Route::apiResource('stations', StationController::class)
            ->middlewareFor(['store', 'update', 'destroy'], 'personal-token');
        Route::middleware('personal-token')->group(static function () { // admin only
            Route::put('station/{oldStationId}/merge/{newStationId}', [StationController::class, 'merge']);
            Route::apiResource('stations/{stationId}/identifiers', StationIdentifierController::class)
                ->only(['store', 'update'])
                ->parameters(['identifiers' => 'identifierId']);
            Route::put('stations/{stationId}/identifiers/{identifierId}/move', [StationIdentifierController::class, 'move']);
            Route::get('stations/{id}/usages', [StationController::class, 'usages'])->whereNumber('id');
            Route::put('stations/{id}/usages/move', [StationController::class, 'moveUsages'])->whereNumber('id');
        });

        Route::group(['prefix' => 'user/self'], static function () { // move new endpoints to users/self to comply api guidelines
            Route::group(['middleware' => ['scope:read-settings-followers']], static function () {
                Route::get('followers', [FollowController::class, 'getFollowers']);
                Route::get('follow-requests', [FollowController::class, 'getFollowRequests']);
                Route::get('followings', [FollowController::class, 'getFollowings']);
            });
            Route::group(['middleware' => ['scope:write-followers']], static function () {
                Route::delete('followers/{userId}', [FollowController::class, 'removeFollowerByUserId']);
                Route::put('follow-requests/{userId}', [FollowController::class, 'approveFollowRequestByUserId']);
                Route::delete('follow-requests/{userId}', [FollowController::class, 'rejectFollowRequestByUserId']);
            });

            Route::get('trusted-by', [TrustedUserController::class, 'indexTrustedBy'])->middleware(['scope:read-settings']);
        });

        Route::group(['prefix' => 'users/self', 'middleware' => ['scope:write-blocks']], static function () {
            Route::get('blocks', [UserController::class, 'getBlockedUsers']);
            Route::get('mutes', [UserController::class, 'getMutedUsers']);
        });

        Route::apiResource('user.trusted', TrustedUserController::class)->only(['index', 'store', 'destroy'])
            ->middlewareFor('index', 'scope:read-settings')
            ->middlewareFor(['store', 'destroy'], 'scope:write-settings-privacy');
        Route::apiResource('reports', ReportController::class)->except(['destroy'])
            ->middlewareFor(['index', 'show', 'update'], 'personal-token');
        Route::apiResource('operators', OperatorController::class)->only(['index'])->middleware('sunset:2027-05-31');
        Route::apiResource('alerts', AlertController::class)
            ->middlewareFor(['show', 'store', 'update', 'destroy'], 'personal-token');

        Route::middleware('personal-token')->group(static function () { // admin only
            Route::put('/operators/{oldOperatorId}/merge/{newOperatorId}', [OperatorController::class, 'merge']);

            Route::apiResource('route-segments', RouteSegmentController::class)->only(['index', 'show', 'store', 'destroy']);
            Route::post('route-segments/{id}/assign-stopovers', [RouteSegmentController::class, 'assignStopovers']);
            Route::post('route-segments/{id}/brouter-preview', [RouteSegmentController::class, 'brouterPreview']);
            Route::post('route-segments/{id}/polyline', [RouteSegmentController::class, 'applyPolyline']);
        });

        Route::apiResource('tickets', TicketController::class)
            ->middlewareFor(['index', 'show'], 'scope:read-statuses')
            ->middlewareFor(['store', 'update', 'destroy'], 'scope:write-statuses');
        Route::get('tickets/{id}/statistics', [TicketController::class, 'statistics'])->middleware(['scope:read-statistics']);

        Route::prefix('community')->group(static function () {
            Route::get('profile', [CommunityController::class, 'getMyProfile']);
            Route::get('history', [CommunityController::class, 'getHistory']);
        });

        Route::prefix('admin')->middleware('personal-token')->group(static function () {
            Route::get('activity', [AdminActivityController::class, 'index']);

            Route::get('users', [AdminUserController::class, 'index']);
            Route::get('users/{id}', [AdminUserController::class, 'show'])->whereNumber('id');
            Route::put('users/{id}', [AdminUserController::class, 'update'])->whereNumber('id');
            Route::put('users/{id}/email', [AdminUserController::class, 'updateEmail'])->whereNumber('id');
            Route::put('users/{id}/roles', [AdminUserController::class, 'updateRoles'])->whereNumber('id');

            Route::get('trips', [AdminTripController::class, 'index']);
            Route::get('trips/{id}', [AdminTripController::class, 'show'])->whereNumber('id');
            Route::post('trips/{id}/reroute', [AdminTripController::class, 'reroute'])->whereNumber('id');

            Route::get('statuses', [AdminStatusController::class, 'index']);
            Route::get('statuses/{id}', [AdminStatusController::class, 'show']);
            Route::put('statuses/{id}', [AdminStatusController::class, 'update']);

            Route::apiResource('events', AdminEventController::class);

            Route::prefix('event-suggestions')->group(static function () {
                Route::get('/', [AdminEventSuggestionController::class, 'index']);
                Route::get('/{id}', [AdminEventSuggestionController::class, 'show'])->whereNumber('id');
                Route::post('/{id}/accept', [AdminEventSuggestionController::class, 'accept'])->whereNumber('id');
                Route::post('/{id}/deny', [AdminEventSuggestionController::class, 'deny'])->whereNumber('id');
            });
        });
    });

    Route::group(['middleware' => ['privacy-policy']], static function () {
        Route::group(['middleware' => ['semiscope:read-statuses']], static function () {
            Route::get('statuses', [StatusController::class, 'enRoute']);
            Route::get('positions', [StatusController::class, 'livePositions']);
            Route::get('positions/{ids}', [StatusController::class, 'getLivePositionForStatus']);
            Route::get('status', [StatusController::class, 'list']);
            Route::get('status/{id}', [StatusController::class, 'show']);
            Route::get('status/{id}/likes', [LikesController::class, 'show']);
            Route::post('trips', [TripController::class, 'createTrip'])->middleware('scope:write-statuses');
            Route::post('trips/route-preview', [TripController::class, 'routePreview'])->middleware('scope:write-statuses');
            Route::get('trips/{id}/statuses', [TripController::class, 'statuses']);
            Route::get('trips', [TripController::class, 'index'])->middleware('scope:read-statuses');
            Route::get('trips/{tripUuid}', [TripController::class, 'show'])
                ->whereUuid('tripUuid')->middleware('scope:write-statuses');
            Route::put('trips/{tripUuid}', [TripController::class, 'update'])
                ->whereUuid('tripUuid')->middleware('scope:write-statuses');
            Route::delete('trips/{tripUuid}', [TripController::class, 'destroy'])
                ->whereUuid('tripUuid')->middleware('scope:write-statuses');
            Route::post('trips/{tripUuid}/copy', [TripController::class, 'copy'])
                ->whereUuid('tripUuid')->middleware('scope:write-statuses');
            Route::post('trips/{tripUuid}/stopovers', [TripStopoverController::class, 'store'])
                ->whereUuid('tripUuid')->middleware('scope:write-statuses');
            Route::post('trips/{tripUuid}/stopovers/shift', [TripStopoverController::class, 'shift'])
                ->whereUuid('tripUuid')->middleware('scope:write-statuses');
            Route::put('trips/{tripUuid}/stopovers/{stopoverUuid}', [TripStopoverController::class, 'update'])
                ->whereUuid(['tripUuid', 'stopoverUuid'])->middleware('scope:write-statuses');
            Route::delete('trips/{tripUuid}/stopovers/{stopoverUuid}', [TripStopoverController::class, 'destroy'])
                ->whereUuid(['tripUuid', 'stopoverUuid'])->middleware('scope:write-statuses');
            Route::get('status/{statusId}/tags', [StatusTagController::class, 'index']);
            Route::get('statuses/{statusIds}/tags', [StatusTagController::class, 'indexForMultiple']);
            Route::get('stopovers/{parameters}', [StatusController::class, 'getStopovers']);
            Route::get('polyline/{parameters}', [StatusController::class, 'getPolyline']);
            Route::get('event/{slug}', [EventController::class, 'show']);
            Route::get('event/{slug}/details', [EventController::class, 'showDetails']);
            Route::get('event/{slug}/statuses', [EventController::class, 'statuses']);
            Route::get('events', [EventController::class, 'index']);
            Route::get('events/{event:uuid}/route-map', [EventController::class, 'routeMap']);
            Route::get('user/{username}', [UserController::class, 'show']);
            Route::get('user/{username}/statuses', [UserController::class, 'statuses']);
        });
        Route::group(['middleware' => ['semiscope:read-statistics']], static function () {
            Route::get('leaderboard', [StatisticsController::class, 'leaderboard']);
            Route::get('leaderboard/distance', [StatisticsController::class, 'leaderboardByDistance']);
            Route::get('leaderboard/{month}', [StatisticsController::class, 'leaderboardForMonth']);
        });
    });
});

Route::group(['prefix' => 'v2', 'middleware' => ['return-json', 'auth:api', 'privacy-policy']], static function () {
    Route::get('notifications', [NotificationsV2Controller::class, 'index'])->middleware('scope:read-notifications');
    Route::get('operators', [OperatorV2Controller::class, 'index']);
    Route::get('statuses/{uuid}', [StatusV2Controller::class, 'show'])
        ->withoutMiddleware('auth:api')
        ->middleware('semiscope:read-statuses');
    Route::put('statuses/{status:uuid}', [StatusV2Controller::class, 'update'])->middleware('scope:write-statuses');
});
