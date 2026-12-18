<?php

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It's a breeze. Simply tell Laravel the URIs it should respond to
| and give it the controller to call when that URI is requested.
|
*/

Route::controllers([
	'auth' => 'Auth\AuthController',
	'password' => 'Auth\PasswordController',
]);

$router->group([
	'middleware' => ['auth'],
], function()
{
	Route::get('/', 'NodeController@index');
	Route::get('/nodes/{nodes}/dailyreadings', [
		'as' => 'nodes.dailyreadings', 'uses' => 'NodeController@getDailyReadings']);
    Route::get('/nodes/{nodes}/hourlyreadings', [
        'as' => 'nodes.hourlyreadings', 'uses' => 'NodeController@getHourlyReadings']);
	Route::post('/nodes/{nodes}/hourlyreadings', 'NodeController@updateHourlyRange');
    Route::post('/nodes/{nodes}/dailyreadings', 'NodeController@updateDailyRange');
	Route::post('/nodes/{nodes}/dailyreport', 'NodeController@dailyReport');
    Route::post('/nodes/{nodes}/hourlyreport', 'NodeController@hourlyReport');
	Route::resource('nodes', 'NodeController', ['only' => [
		'index', 'show'
	]]);
	Route::get('/profile', 'ProfileController@getProfile');
});

$router->group([
	'namespace' => 'Admin',
	'middleware' => ['auth', 'admin'],
], function ()
{
	Route::get('admin', 'UserController@index');
	Route::resource('admin/users', 'UserController');
	Route::get('admin/users/{users}/log', 'UserController@getLog');
	Route::resource('admin/employees', 'EmployeeController');
	Route::resource('admin/users.nodes', 'NodeUserController',  ['only' => [
		'store', 'destroy']]);
	Route::resource('admin/employees.nodes', 'NodeEmployeeController', ['only' => [
		'store', 'destroy']]);
	Route::resource('admin/nodes', 'NodeController', ['only' => [
		'index', 'edit', 'update', 'show', 'destroy']]);
    Route::get('/admin/nodes/{nodes}/dailyreadings', [
        'as' => 'admin/nodes.dailyreadings', 'uses' => 'NodeController@getDailyReadings']);
    Route::get('/admin/nodes/{nodes}/hourlyreadings', [
        'as' => 'admin/nodes.hourlyreadings', 'uses' => 'NodeController@getHourlyReadings']);
    Route::post('/admin/nodes/{nodes}', 'NodeController@updateRange');
    Route::post('/admin/reading/ignore', 'NodeController@updateIgnore');

    Route::resource('admin/nodes.users', 'UserNodeController', ['only' => [
		'store', 'destroy']]);
    Route::resource('admin/modems', 'ModemController');
});
