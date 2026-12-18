<?php namespace App\Providers;

use App\UserLog;
use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider {

	/**
	 * The event handler mappings for the application.
	 *
	 * @var array
	 */
	protected $listen = [
		'event.name' => [
			'EventListener',
		],
	];

	/**
	 * Register any other events for your application.
	 *
	 * @param  \Illuminate\Contracts\Events\Dispatcher  $events
	 * @return void
	 */
	public function boot(DispatcherContract $events)
	{
		parent::boot($events);

		$events->listen('auth.login', function ($user, $remember) {
			UserLog::create(
				[
					'user_id' => $user->id,
					'ip' => \Request::ip(),
					'date_login' => \Carbon\Carbon::now(),
				]
			);
			$profile = $user->profile();
			if ($profile) {
				$profile->update(['last_login' => \Carbon\Carbon::now(), 'last_ip' => \Request::ip()]);
			}
		});
	}

}
