<?php

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

$router->get('/', function () use ($router) {
    return $router->app->version();
    // return redirect(env('WEB_URL'));
});


// cors
$router->group(['middleware' => 'cors'], function () use ($router) {
    $router->options('/{any:.*}', function () {
        return response()->json(['methods' => 'OPTIONS'], 200);
    });

    // system app
    $router->group(['middleware' => 'identify'], function () use ($router) {

        // router for Auth namespace
        $router->group(['namespace' => 'Auth', 'prefix' => 'auth'], function () use ($router) {
            // login
            $router->post('in', 'AuthController@authIn');
            // logout
            $router->post('out', 'AuthController@authOut');
            // getUserByToken
            $router->post('getUserByToken', 'AuthController@getUserByToken');
            // check auth
            $router->post('check', 'AuthController@checkAuth');
            // validate email
            $router->get('valid', 'AuthController@valid');
            // logout jika tidak ada token
            $router->get('checkToken/{id}', 'AuthController@checkToken');
        });

        // router for Settings namespace
        $router->group(['namespace' => 'Settings', 'prefix' => 'mst'], function () use ($router) {

            // router Group for Setting User
            $router->group(['prefix' => 'test'], function () use ($router) {
                // show all user
                $router->post('trial', 'TestController@trial');
                $router->post('verif', 'TestController@verif');
            });

            // router Group for Setting User
            // $router->group(['middleware' => 'authenticate'], function () use ($router) {
            $router->group(['prefix' => 'user'], function () use ($router) {
                // show all user
                $router->get('show', 'UserController@show');
                // show all user
                $router->get('getBy/{id}', 'UserController@getBy');
                // show all user
                $router->get('getByUserId/{id}', 'UserController@getByUserId');
                // show Fullname user
                $router->get('getByUserFullname/{id}', 'UserController@getByUserFullname');
                // show user KFTD
                $router->get('getKFTDid/{id}', 'UserController@getKFTDid');
                // show all user 
                $router->get('getSlipByUserId/{id}', 'UserController@getSlipByUserId');
                // show all user
                $router->get('getCategoryPtkp/{id}', 'UserController@getCategoryPtkp');
                // add new user per 1 record
                $router->post('add', 'UserController@add');
                // edit user
                $router->post('edit', 'UserController@edit');
                // reset password
                $router->post('resetPassword', 'UserController@resetPassword');
                // reset perangkat id
                $router->post('resetDeviceId', 'UserController@resetDeviceId');
                // send verification
                $router->post('sendVerification', 'UserController@sendVerification');
                // export template
                $router->post('exportData', 'UserController@exportData');
                $router->post('exportDataUser', 'UserController@exportDataUser');
                // upload user from excel
                $router->post('uploadUser', 'UserController@uploadUser');
                // soft delete
                $router->post('delete', 'UserController@delete');
            });

            // router Group for Setting Menu
            $router->group(['prefix' => 'menu'], function () use ($router) {
                // show all menu
                $router->get('show', 'MenuController@show');
                $router->get('show/{menu_status}', 'MenuController@show');
                // show all submenu
                $router->get('getSubmenu', 'MenuController@getSubmenu');
                // get kode
                $router->get('getCode', 'MenuController@getCode');
                // get menu by user id
                $router->get('getByUsersId/{id}', 'MenuController@getByUsersId');
                // add new menu
                $router->post('add', 'MenuController@add');
                // add new menu
                $router->post('edit', 'MenuController@edit');
                // change status menu
                $router->post('changeStatus', 'MenuController@changeStatus');
                // change status sub menu
                $router->post('changeStatusSubmenu', 'MenuController@changeStatusSubmenu');
                // change status sub menu
                $router->post('editSubmenu', 'MenuController@editSubmenu');
            });
            // });
        });
        // route master namespace
        $router->group(['namespace' => 'Master', 'prefix' => 'mst'], function () use ($router) {

            // router Group for Master Absence
            $router->group(['prefix' => 'masterAbsence'], function () use ($router) {
                // get all data master absence
                $router->get('show', 'MasterAbsenceController@show');
                // generate code
                $router->get('getCode', 'MasterAbsenceController@getCode');
                // get by id data master absence
                $router->get('getById/{id}', 'MasterAbsenceController@getById');
                // add new master absence per 1 record
                $router->post('add', 'MasterAbsenceController@add');
                // edit new master absence per 1 record
                $router->post('edit', 'MasterAbsenceController@edit');
                // delete row
                $router->post('delete', 'MasterAbsenceController@delete');
                // get master cuti
                $router->get('getCuti', 'MasterAbsenceController@getCuti');
                // get master sakit
                $router->get('getSakit', 'MasterAbsenceController@getSakit');
                // get master izin
                $router->get('getIzin', 'MasterAbsenceController@getIzin');
            });

            // router Group for Master role access
            $router->group(['prefix' => 'masterRoles'], function () use ($router) {
                // get all data master role access
                $router->get('show', 'MasterRolesController@show');
                // generate code
                $router->get('getCode', 'MasterRolesController@getCode');
                // get by id data master role access
                $router->get('getById/{id}', 'MasterRolesController@getById');
                // add new master role access per 1 record
                $router->post('add', 'MasterRolesController@add');
                // edit new master role access per 1 record
                $router->post('edit', 'MasterRolesController@edit');
                // delete row
                $router->post('delete', 'MasterRolesController@delete');
            });

            // router Group for Master Customer
            $router->group(['prefix' => 'masterCustomer'], function () use ($router) {
                // get all data master customer
                $router->get('show', 'MasterCustomerController@show');
                $router->get('showList', 'MasterCustomerController@showList');
                $router->get('showByGaji', 'MasterCustomerController@showByGaji');
                // generate code
                $router->get('getCode', 'MasterCustomerController@getCode');
                // get by id data master customer
                $router->get('getByCustomerCode/{id}', 'MasterCustomerController@getByCustomerCode');
                // get by id data master customer
                $router->get('getKFTD', 'MasterCustomerController@getKFTD');
                // add new master customer per 1 record
                $router->post('add', 'MasterCustomerController@add');
                // upload new master customer from excel
                $router->post('uploadCustomer', 'MasterCustomerController@uploadCustomer');
                // Edit master customer jika ada data yg null
                $router->post('editCustomer', 'MasterCustomerController@editCustomer');
                // edit new master customer per 1 record
                $router->post('edit', 'MasterCustomerController@edit');
                // delete row
                $router->post('delete', 'MasterCustomerController@delete');
                // export template
                $router->post('exportData', 'MasterCustomerController@exportData');
            });

            // router Group for Master Ptkp
            $router->group(['prefix' => 'masterPtkp'], function () use ($router) {
                // get all data master Ptkp
                $router->get('show', 'MasterPtkpController@show');
                // generate code
                $router->get('getCode', 'MasterPtkpController@getCode');
                // get by id data master Ptkp
                $router->get('getByPtkpCode/{id}', 'MasterPtkpController@getByPtkpCode');
                // add new master Ptkp per 1 record
                $router->post('add', 'MasterPtkpController@add');
                // upload new master Ptkp from excel
                $router->post('uploadPtkp', 'MasterPtkpController@uploadPtkp');
                // edit new master Ptkp per 1 record
                $router->post('edit', 'MasterPtkpController@edit');
                // delete row
                $router->post('delete', 'MasterPtkpController@delete');
                // export template
                $router->post('exportData', 'MasterPtkpController@exportData');
            });

            // router Group for Master PPH21
            $router->group(['prefix' => 'masterPph21'], function () use ($router) {
                // get all data master PPH21
                $router->get('show', 'MasterPph21Controller@show');
                $router->get('showPtkp', 'MasterPph21Controller@showPtkp');
                // generate code
                $router->get('getCode', 'MasterPph21Controller@getCode');
                // get by id data master PPH21
                $router->get('getByPPH21Code/{id}', 'MasterPph21Controller@getByPPH21Code');
                // add new master PPH21 per 1 record
                $router->post('add', 'MasterPph21Controller@add');
                // upload new master PPH21 from excel
                $router->post('uploadPph21', 'MasterPph21Controller@uploadPph21');
                // edit new master PPH21 per 1 record
                $router->post('edit', 'MasterPph21Controller@edit');
                // delete row
                $router->post('delete', 'MasterPph21Controller@delete');
                // export template
                $router->post('exportData', 'MasterPph21Controller@exportData');
            });

            // router Group for Master Bpjs
            $router->group(['prefix' => 'masterBpjs'], function () use ($router) {
                // get all data master Bpjs
                $router->get('show', 'MasterBpjsController@show');
                $router->get('showUmur', 'MasterBpjsController@showUmur');
                $router->get('showUmurActive', 'MasterBpjsController@showUmurActive');
                // generate code
                $router->get('getCode', 'MasterBpjsController@getCode');
                // get by id data master Bpjs
                $router->get('getByBpjsCode/{id}', 'MasterBpjsController@getByBpjsCode');
                // add new master Bpjs per 1 record
                $router->post('add', 'MasterBpjsController@add');
                $router->post('addUmur', 'MasterBpjsController@addUmur');
                // upload new master Bpjs from excel
                $router->post('uploadBpjs', 'MasterBpjsController@uploadBpjs');
                // edit new master Bpjs per 1 record
                $router->post('edit', 'MasterBpjsController@edit');
                $router->post('ubahStatus', 'MasterBpjsController@ubahStatus');
                $router->post('ubahStatusNonAktif', 'MasterBpjsController@ubahStatusNonAktif');
                // delete row
                $router->post('delete', 'MasterBpjsController@delete');
                // export template
                $router->post('exportData', 'MasterBpjsController@exportData');
            });

            // router Group for Master Bank
            $router->group(['prefix' => 'masterBank'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'MasterBankController@show');
                // generate code
                $router->get('getCode', 'MasterBankController@getCode');
                // get by id data master Bank
                $router->get('getByBankCode/{id}', 'MasterBankController@getByBankCode');
                // add new master Bank per 1 record
                $router->post('add', 'MasterBankController@add');
                // upload new master Bank from excel
                $router->post('uploadBank', 'MasterBankController@uploadBank');
                // edit new master Bank per 1 record
                $router->post('edit', 'MasterBankController@edit');
                // delete row
                $router->post('delete', 'MasterBankController@delete');
                // export template
                $router->post('exportData', 'MasterBankController@exportData');
            });

            // router Group for Master Area
            $router->group(['prefix' => 'masterArea'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'MasterAreaController@show');
                $router->get('showUserSalesManager', 'MasterAreaController@showUserSalesManager');
                // generate code
                $router->get('getCode', 'MasterAreaController@getCode');
                // get by id data master Bank
                $router->get('getByBankCode/{id}', 'MasterAreaController@getByBankCode');
                // add new master Bank per 1 record
                $router->post('add', 'MasterAreaController@add');
                $router->post('addASM', 'MasterAreaController@addASM');
                $router->post('deleteASM', 'MasterAreaController@deleteASM');
                // edit new master Bank per 1 record
                $router->post('edit', 'MasterAreaController@edit');
                $router->post('changeStatus', 'MasterAreaController@changeStatus');
                // delete row
                $router->post('delete', 'MasterAreaController@delete');
            });
            
            // router Group for Master Cabang
            $router->group(['prefix' => 'masterCabang'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'MasterCabangController@show');
                $router->get('showASS', 'MasterCabangController@showASS');
                $router->post('showByUser', 'MasterCabangController@showByUser');
                $router->post('ubahStatusS', 'MasterCabangController@ubahStatusS');
                $router->get('showUserSalesSupervisor', 'MasterCabangController@showUserSalesSupervisor');
                // generate code
                $router->get('getCode', 'MasterCabangController@getCode');
                // get by id data master Bank
                $router->get('getCabangByArea/{id}', 'MasterCabangController@getCabangByArea');
                // add new master Bank per 1 record
                $router->post('add', 'MasterCabangController@add');
                $router->post('addASS', 'MasterCabangController@addASS');
                // edit new master Bank per 1 record
                $router->post('edit', 'MasterCabangController@edit');
                $router->post('changeStatus', 'MasterCabangController@changeStatus');
                // delete row
                $router->post('delete', 'MasterCabangController@delete');
            });

            // router Group for Master Area
            $router->group(['prefix' => 'masterChannel'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'MasterChannelController@show');
                // generate code
                $router->get('getCode', 'MasterChannelController@getCode');
                // get by id data master Bank
                $router->get('getByBankCode/{id}', 'MasterChannelController@getByBankCode');
                // add new master Bank per 1 record
                $router->post('add', 'MasterChannelController@add');
                // edit new master Bank per 1 record
                $router->post('edit', 'MasterChannelController@edit');
                $router->post('ubahStatus', 'MasterChannelController@ubahStatus');
                // delete row
                $router->post('delete', 'MasterChannelController@delete');
            });

            // router Group for Master Brand
            $router->group(['prefix' => 'masterBrand'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'MasterBrandController@show');
                $router->post('postBrand', 'MasterBrandController@postBrand');
                $router->post('deleteBrand', 'MasterBrandController@deleteBrand');
                $router->post('add', 'MasterBrandController@add');
            });
            $router->options('/{any:.*}', function () {
                return response('', 200);
            });

            // router Group for Master Store
            $router->group(['prefix' => 'masterStore'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'masterStoreController@show');
                $router->get('showChannelList', 'masterStoreController@showChannelList');
                $router->get('showCabangLMT', 'masterStoreController@showCabangLMT');
                $router->post('add', 'masterStoreController@add');
                $router->post('ubahStatus', 'masterStoreController@ubahStatus');
            });

            // router Group for Master Campaign
            $router->group(['prefix' => 'masterCampaign'], function () use ($router) {
                // get all data master Bank
                $router->get('show', 'MasterCampaignController@show');
                $router->get('getCampaignCode', 'MasterCampaignController@getCampaignCode');
                $router->post('addCampaign', 'MasterCampaignController@addCampaign');
                $router->post('add', 'MasterCampaignController@add');
                $router->post('ubahStatus', 'MasterCampaignController@ubahStatus');
                $router->get('showDataReport', 'MasterCampaignController@showDataReport');
                $router->post('salesReadCampaign', 'MasterCampaignController@salesReadCampaign');
                
                // broadcast
                $router->post('getBroadcastCode', 'MasterCampaignController@getBroadcastCode');
                $router->post('broadcastCampaign', 'MasterCampaignController@broadcastCampaign');
                $router->post('getCampaignByAss', 'MasterCampaignController@getCampaignByAss');
                $router->post('exportData', 'MasterCampaignController@exportData');
                $router->post('exportExcel', 'MasterCampaignController@exportExcel');
            });

            // router Group for Master Komponen
            $router->group(['prefix' => 'masterKomponen'], function () use ($router) {
                // get all data master Komponen
                $router->get('show', 'MasterKomponenController@show');
                // generate code
                $router->get('getCode', 'MasterKomponenController@getCode');
                // get by id data master Komponen
                $router->get('getByKomponenCode/{id}', 'MasterKomponenController@getByKomponenCode');
                // add new master Komponen per 1 record
                $router->post('add', 'MasterKomponenController@add');
                // upload new master Komponen from excel
                $router->post('uploadKomponen', 'MasterKomponenController@uploadKomponen');
                // edit new master Komponen per 1 record
                $router->post('edit', 'MasterKomponenController@edit');
                // delete row
                $router->post('delete', 'MasterKomponenController@delete');
                // export template
                $router->post('exportData', 'MasterKomponenController@exportData');
            });

            // router Group for Master Ump 
            $router->group(['prefix' => 'masterUmp'], function () use ($router) {
                // get all data master Ump
                $router->get('show', 'MasterUmpController@show');
                // generate code
                $router->get('getCode', 'MasterUmpController@getCode');
                // get by id data master Ump
                $router->get('getByUmpCode/{id}', 'MasterUmpController@getByUmpCode');
                // add new master Ump per 1 record
                $router->post('add', 'MasterUmpController@add');
                // upload new master Ump from excel
                $router->post('uploadUmp', 'MasterUmpController@uploadUmp');
                // edit new master Ump per 1 record
                $router->post('edit', 'MasterUmpController@edit');
                // edit select master Ump per 1 record
                $router->post('editSelected', 'MasterUmpController@editSelected');
                // delete row
                $router->post('delete', 'MasterUmpController@delete');
                // export template
                $router->post('exportData', 'MasterUmpController@exportData');
            });

            // router Group for Master Customer
            $router->group(['prefix' => 'masterCustomer'], function () use ($router) {
                // get all data master customer
                $router->get('show', 'MasterCustomerController@show');
                $router->get('showUMP', 'MasterCustomerController@showUMP');
                // generate code
                $router->get('getCode', 'MasterCustomerController@getCode');
                // get by id data master customer
                $router->get('getByCustomerCode/{id}', 'MasterCustomerController@getByCustomerCode');
                // add new master customer per 1 record
                $router->post('add', 'MasterCustomerController@add');
                // upload new master customer from excel
                $router->post('uploadCustomer', 'MasterCustomerController@uploadCustomer');
                // edit new master customer per 1 record
                $router->post('edit', 'MasterCustomerController@edit');
                // delete row
                $router->post('delete', 'MasterCustomerController@delete');
                // export template
                $router->post('exportData', 'MasterCustomerController@exportData');
            });

            // router Group for Master Cutoff
            $router->group(['prefix' => 'masterCutoff'], function () use ($router) {
                // get all data master cutoff
                $router->get('show', 'MasterCutoffController@show');
                // generate code
                $router->get('getCode', 'MasterCutoffController@getCode');
                // get by id data master cutoff
                $router->get('getById/{id}', 'MasterCutoffController@getById');
                // get by id data master cutoff
                $router->get('getByCustomerCode/{id}', 'MasterCutoffController@getByCustomerCode');
                // add new master cutoff per 1 record
                $router->post('add', 'MasterCutoffController@add');
                // edit new master cutoff per 1 record
                $router->post('edit', 'MasterCutoffController@edit');
                // delete row
                $router->post('delete', 'MasterCutoffController@delete');
            });

            // router Group for Master Schedule
            $router->group(['prefix' => 'masterSchedule'], function () use ($router) {
                // get all data master schedule
                $router->get('show', 'MasterScheduleController@show');
                // get all data master schedule group by schedule code
                $router->get('getAll', 'MasterScheduleController@getAll');
                // get by schedule code
                $router->get('getByScheduleCode/{id}', 'MasterScheduleController@getByScheduleCode');
                // get all data master schedule by cust code
                $router->get('getByCustomerCode/{id}', 'MasterScheduleController@getByCustomerCode');
                // generate code
                $router->get('getCode', 'MasterScheduleController@getCode');
                // get by id data master schedule
                $router->get('getById/{id}', 'MasterScheduleController@getById');
                // add new master schedule per 1 record
                $router->post('add', 'MasterScheduleController@add');
                // edit new master schedule per 1 record
                $router->post('edit', 'MasterScheduleController@edit');
                // delete row
                $router->post('delete', 'MasterScheduleController@delete');
            });

            // router Group for Master Departemen
            $router->group(['prefix' => 'masterDepartemen'], function () use ($router) {
                // get all data master departemen
                $router->get('show', 'MasterDepartemenController@show');
                // get all data master departemen by customer code
                $router->get('getByCustomerCode/{id}', 'MasterDepartemenController@getByCustomerCode');
                // generate code
                $router->get('getCode', 'MasterDepartemenController@getCode');
                // get by id data master departemen
                // $router->get('getById/{id}', 'MasterDepartemenController@getById');
                // add new master departemen per 1 record
                $router->post('add', 'MasterDepartemenController@add');
                // upload master departemen
                $router->post('uploadDepartemen', 'MasterDepartemenController@uploadDepartemen');
                // edit new master departemen per 1 record
                $router->post('edit', 'MasterDepartemenController@edit');
                // export data master departemen
                $router->post('exportData', 'MasterDepartemenController@exportData');
                // delete row
                $router->post('delete', 'MasterDepartemenController@delete');
            });

            // router Group for Master CustomerPlacement
            $router->group(['prefix' => 'masterCustomerPlacement'], function () use ($router) {
                // get all data master CustomerPlacement
                $router->get('show', 'MasterCustomerPlacementController@show');
                // get all data master CustomerPlacement by customer code
                $router->get('getByCustomerCode/{id}', 'MasterCustomerPlacementController@getByCustomerCode');
                //get user placement by customer
                $router->get('getUserPlacement/{id}', 'MasterCustomerPlacementController@getUserPlacement');
                //get user placement by users_id
                $router->get('getPlacement/{id}', 'MasterCustomerPlacementController@getPlacement');
                // generate code
                $router->get('getCode', 'MasterCustomerPlacementController@getCode');
                // get by id data master CustomerPlacement
                // $router->get('getById/{id}', 'MasterCustomerPlacementController@getById');
                // add new master CustomerPlacement per 1 record
                $router->post('add', 'MasterCustomerPlacementController@add');
                $router->post('addUserPlacement', 'MasterCustomerPlacementController@addUserPlacement');
                // edit new master CustomerPlacement per 1 record
                $router->post('edit', 'MasterCustomerPlacementController@edit');
                // export data master CustomerPlacement
                $router->post('exportData', 'MasterCustomerPlacementController@exportData');
                // delete row
                $router->post('delete', 'MasterCustomerPlacementController@delete');
            });

            // router Group for Master SpecialLeave
            $router->group(['prefix' => 'masterSpecialLeave'], function () use ($router) {
                // get all data master departemen
                $router->get('show', 'MasterSpecialLeaveController@show');
                // get all data master departemen
                $router->get('getCode', 'MasterSpecialLeaveController@getCode');
                // add new master departemen per 1 record
                $router->post('add', 'MasterSpecialLeaveController@add');
                // edit new master departemen per 1 record
                $router->post('edit', 'MasterSpecialLeaveController@edit');
                // delete row
                $router->post('delete', 'MasterSpecialLeaveController@delete');
            });

            // router Group for Master Config
            $router->group(['prefix' => 'masterConfig'], function () use ($router) {
                // get all data master departemen
                $router->get('show', 'MasterConfigController@show');
                // list config
                $router->get('showConfigList', 'MasterConfigController@showConfigList');
                // get by id master departemen
                $router->get('getById/{id}', 'MasterConfigController@getById');
                // get code master departemen
                $router->get('getCode', 'MasterConfigController@getCode');
                // add new master departemen per 1 record
                $router->post('add', 'MasterConfigController@add');
                // edit new master departemen per 1 record
                $router->post('edit', 'MasterConfigController@edit');
                // delete row
                $router->post('delete', 'MasterConfigController@delete');
                // upload konfig
                $router->post('uploadConfig', 'MasterConfigController@uploadConfig');
                // export template config
                $router->post('exportData', 'MasterConfigController@exportData');
            });

            // router Group for Master Componen
            $router->group(['prefix' => 'masterComponen'], function () use ($router) {
                // get all data master departemen
                $router->get('show', 'MasterComponenController@show');
                $router->get('cobaQuery', 'MasterComponenController@cobaQuery');
                // list config
                $router->get('showConfigList', 'MasterComponenController@showConfigList');
                // get by id master departemen
                $router->get('getById/{id}', 'MasterComponenController@getById');
                // get code master departemen
                $router->get('getCode', 'MasterComponenController@getCode');
                // add new master departemen per 1 record
                $router->post('add', 'MasterComponenController@add');
                // edit new master departemen per 1 record
                $router->post('edit', 'MasterComponenController@edit');
                // delete row
                $router->post('delete', 'MasterComponenController@delete');
                // upload konfig
                $router->post('uploadComponen', 'MasterComponenController@uploadComponen');
                // export template config
                $router->post('exportData', 'MasterComponenController@exportData');
            });
            // router Group for Outlet
            $router->group(['prefix' => 'masterOutlet'], function () use ($router) {
                // get all data Outlet
                $router->get('show', 'MasterOutletController@show');
                // get all data Outlet by customer code
                $router->get('getByOutletCode/{id}', 'MasterOutletController@getByOutletCode');
                // generate code
                $router->get('getCode', 'MasterOutletController@getCode');
                // get by id data Outlet
                $router->get('getById/{id}', 'MasterOutletController@getById');
                // add new Outlet per 1 record
                $router->post('add', 'MasterOutletController@add');
                // add new Outlet from web
                $router->post('addFromWeb', 'MasterOutletController@addFromWeb');
                // edit new Outlet per 1 record
                $router->post('edit', 'MasterOutletController@edit');
                // delete row
                $router->post('delete', 'MasterOutletController@delete');
                // upload
                $router->post('uploadOutlet', 'MasterOutletController@uploadOutlet');
                // export template
                $router->post('exportData', 'MasterOutletController@exportData');
                // get data site config
                $router->get('getOutletByCode/{outlet_code}', 'MasterOutletController@getOutletByCode');
                //get user placement by users_id
                $router->get('getOutletByUserId/{id}', 'MasterOutletController@getOutletByUserId');
                //get user placement by users_id
                $router->get('getInactiveOutlets', 'MasterOutletController@getInactiveOutlets');
                //get user placement by users_id
                $router->post('updateStatus/{id}', 'MasterOutletController@updateStatus');
                //get outlet placement by customer code
                $router->get('getPlacementVisit', 'MasterOutletController@getPlacementVisit');
            });

            // router Group for Master Target access
            $router->group(['prefix' => 'masterTarget'], function () use ($router) {
                // get all data master Target access
                $router->get('show', 'MasterTargetController@show');
                // generate code
                $router->get('getCode', 'MasterTargetController@getCode');
                // get by id data master Target access
                $router->get('getById/{id}', 'MasterTargetController@getById');
                // add new master Target access per 1 record
                $router->post('add', 'MasterTargetController@add');
                // edit new master Target access per 1 record
                $router->post('edit', 'MasterTargetController@edit');
                // delete row
                $router->post('delete', 'MasterTargetController@delete');
            });
        });

        // route transaction namespace
        $router->group(['namespace' => 'Transactions', 'prefix' => 'trx'], function () use ($router) {

            // router Group for Absence
            $router->group(['prefix' => 'absence'], function () use ($router) {
                // add new absence per 1 record
                $router->post('add', 'AbsenceController@add');
                // edit new absence per 1 record
                $router->post('edit', 'AbsenceController@edit');
                // get data absence
                $router->get('show', 'AbsenceController@show');
                // get data absence by customer code
                $router->get('getByCustomerCode/{id}', 'AbsenceController@getByCustomerCode');
                // upload from base64
                $router->post('upload', 'AbsenceController@upload');
                // upload from file type
                $router->post('uploadTypeFile', 'AbsenceController@uploadTypeFile');
                // edit data
                $router->post('edit', 'AbsenceController@edit');
                // edit data
                $router->get('getByIdUsers/{id}', 'AbsenceController@getByIdUsers');
            });

            // router Group for Attendee
            $router->group(['prefix' => 'attendee'], function () use ($router) {
                // add new attendee per 1 record
                $router->post('add', 'AttendeeController@add');
                // get data last in
                $router->post('getScheduleOut', 'AttendeeController@getScheduleOut');
                // edit new attendee per 1 record
                $router->post('edit', 'AttendeeController@edit');
                // get all data attendee
                $router->get('show', 'AttendeeController@show');
                // get data attendee by id
                $router->get('getById/{id}', 'AttendeeController@getById');
                // get one row by users id data attendee
                $router->get('getByUsersId/{id}', 'AttendeeController@getByUsersId');
                // get by id
                $router->get('getAllByUserId/{id}', 'AttendeeController@getAllByUserId');
                // get by date
                $router->post('getRekapByDate', 'AttendeeController@getRekapByDate');
                // get by periode
                $router->post('getRekapByPeriode', 'AttendeeController@getRekapByPeriode');
                // save image attendee
                $router->post('upload', 'AttendeeController@upload');
                // export excel
                $router->post('exportData', 'AttendeeController@exportData');
                // get summary record
                $router->post('summary', 'AttendeeController@summary');
                // get summary record for excel export
                $router->post('exportDataSummary', 'AttendeeController@exportDataSummary');
                // get template for upload
                $router->post('exportTemplate', 'AttendeeController@exportTemplate');
                // upload kehadiran
                $router->post('uploadAttendee', 'AttendeeController@uploadAttendee');
                // update kehadiran via web
                $router->post('updateViaWeb', 'AttendeeController@updateViaWeb');
                // soft delete kehadiran
                $router->post('delete', 'AttendeeController@delete');
            });

            // router Group for Schedule
            $router->group(['prefix' => 'schedule'], function () use ($router) {
                // add new schedule per 1 record
                $router->post('add', 'ScheduleController@add');
                // edit new schedule per 1 record
                $router->post('edit', 'ScheduleController@edit');
                // get all data schedule
                $router->get('show', 'ScheduleController@show');
                // get data schedule per user
                $router->post('getScheduleByUserId', 'ScheduleController@getScheduleByUserId');
                // get all data schedule
                $router->get('getScheduleByCustomer/{id}', 'ScheduleController@getScheduleByCustomer');
                // get data schedule by id
                $router->get('getById/{id}', 'ScheduleController@getById');
                // upload via excel
                $router->post('uploadSchedule', 'ScheduleController@uploadSchedule');
                // export excel
                $router->post('exportData', 'ScheduleController@exportData');
                // check shift
                $router->get('checkShift/{id}', 'ScheduleController@checkShift');
                // soft delete schedule
                $router->post('delete', 'ScheduleController@delete');
                // soft delete schedule
                $router->post('deleteBulk', 'ScheduleController@deleteBulk');
            });

            // router Group for Holiday
            $router->group(['prefix' => 'holiday'], function () use ($router) {
                // add new holiday per 1 record
                $router->post('add', 'HolidayController@add');
                // edit new holiday per 1 record
                $router->post('edit', 'HolidayController@edit');
                // get all data holiday
                $router->get('show', 'HolidayController@show');
                // get all data holiday by date range
                $router->post('getByDateRange', 'HolidayController@getByDateRange');
                // upload holiday
                $router->post('uploadHoliday', 'HolidayController@uploadHoliday');
                // upload holiday
                $router->post('exportData', 'HolidayController@exportData');
                // generate code holiday
                $router->get('getCode', 'HolidayController@getCode');
                // get data holiday by id
                $router->get('getById/{id}', 'HolidayController@getById');
                // delete row
                $router->post('delete', 'HolidayController@delete');
            });

            // router Group for Placement Departemen
            $router->group(['prefix' => 'placement'], function () use ($router) {
                // add new departemen per 1 record
                $router->post('add', 'PlacementDepartemenController@add');
                // edit new departemen per 1 record
                $router->post('edit', 'PlacementDepartemenController@edit');
                // get data departemen
                $router->get('show', 'PlacementDepartemenController@show');
                // upload route
                $router->post('upload', 'PlacementDepartemenController@upload');
            });

            // router Group for Site Schedule
            $router->group(['prefix' => 'siteSchedule'], function () use ($router) {
                // get data departemen
                $router->get('show', 'SiteScheduleController@show');
                // get all data master schedule by cust code group by schedule code
                $router->get('groupScheduleByCustomerCode/{id}', 'SiteScheduleController@groupScheduleByCustomerCode');
                // add new departemen per 1 record
                $router->post('add', 'SiteScheduleController@add');
                // edit new departemen per 1 record
                $router->post('edit', 'SiteScheduleController@edit');
                // departemen per 1 record
                $router->get('getScheduleByCustomer/{id}', 'SiteScheduleController@getScheduleByCustomer');
                // export schedule customer
                $router->post('exportData', 'SiteScheduleController@exportData');
                // 
                $router->get('getTodayScheduleListByCust/{id}', 'SiteScheduleController@getTodayScheduleListByCust');
            });

            // router group for Pic
            $router->group(['prefix' => 'pic'], function () use ($router) {
                // get data all pic
                $router->get('show', 'PicController@show');
                // get data pic
                $router->get('getByCustomerCode/{id}', 'PicController@getByCustomerCode');
                // add data pic
                $router->post('add', 'PicController@add');
                // edit data pic
                $router->post('edit', 'PicController@edit');
            });

            // router group for GajiPokok
            $router->group(['prefix' => 'gajiPokok'], function () use ($router) {
                // get all data GajiPokok
                $router->get('show/{id}', 'GajiPokokController@show');
                // get data GajiPokok
                $router->get('getByCustomerCode/{id}', 'GajiPokokController@getByCustomerCode');
                $router->post('getUserByCustomer', 'GajiPokokController@getUserByCustomer');
                // add data GajiPokok
                $router->post('add', 'GajiPokokController@add');
                $router->post('uploadGaji', 'GajiPokokController@uploadGaji');
                // edit data GajiPokok
                $router->post('edit', 'GajiPokokController@edit');
            });
            // router group for Tunjangan
            $router->group(['prefix' => 'tunjangan'], function () use ($router) {
                // get all data Tunjangan
                $router->get('show', 'TunjanganController@show');
                // get data Tunjangan
                $router->get('getByCustomerCode/{id}', 'TunjanganController@getByCustomerCode');
                // add data Tunjangan
                $router->post('add', 'TunjanganController@add');
                // edit data Tunjangan
                $router->post('edit', 'TunjanganController@edit');
                // edit data get code
                $router->get('getCode', 'TunjanganController@getCode');
            });

            // router group for DataRekening
            $router->group(['prefix' => 'dataRekening'], function () use ($router) {
                // get all data DataRekening
                $router->get('show', 'DataRekeningController@show');
                // get data DataRekening
                $router->get('getByCustomerCode/{id}', 'DataRekeningController@getByCustomerCode');
                // add data DataRekening
                $router->post('add', 'DataRekeningController@add');
                $router->post('exportData', 'DataRekeningController@exportData');
                $router->post('uploadRekening', 'DataRekeningController@uploadRekening');
                // edit data DataRekening
                $router->post('edit', 'DataRekeningController@edit');
            });


            // router group for site special leave
            $router->group(['prefix' => 'siteSpecialLeave'], function () use ($router) {
                // get data pic
                $router->get('show', 'SiteSpecialLeaveController@show');
                // get data pic
                $router->get('getByCustomerCode/{customer_code}', 'SiteSpecialLeaveController@getByCustomerCode');
                // add data pic
                $router->post('add', 'SiteSpecialLeaveController@add');
                // edit data pic
                $router->post('edit', 'SiteSpecialLeaveController@edit');
                // get duration by leave code
                $router->post('getDurationByCode', 'SiteSpecialLeaveController@getDurationByCode');
            });

            // router group for Site Config
            $router->group(['prefix' => 'siteConfig'], function () use ($router) {
                // get data site config
                $router->get('show', 'SiteConfigController@show');
                // get data site config
                $router->get('getByCustomerCode/{id}', 'SiteConfigController@getByCustomerCode');
                // get data bpjs site config
                $router->get('getBpjsByCustomerCode/{id}', 'SiteConfigController@getBpjsByCustomerCode');
                // get data site config
                $router->post('getByConfigCode', 'SiteConfigController@getByConfigCode');
                // get data site config
                $router->get('getChangeScheduleByCustomerCode/{id}', 'SiteConfigController@getChangeScheduleByCustomerCode');
                // add data site config
                $router->post('add', 'SiteConfigController@add');
                // upload data site config
                $router->post('uploadSiteConfig', 'SiteConfigController@uploadSiteConfig');
                // edit data site config
                $router->post('edit', 'SiteConfigController@edit');
                // edit data site config
                $router->post('delete', 'SiteConfigController@delete');
                // export data site config
                $router->post('exportData', 'SiteConfigController@exportData');
            });

            // router group for Site Config
            $router->group(['prefix' => 'siteComponen'], function () use ($router) {
                // get data site config
                $router->get('show', 'SiteComponenController@show');
                // get data site config
                $router->get('getByCustomer/{id}', 'SiteComponenController@getByCustomer');
                $router->get('getByCustomerActive/{id}', 'SiteComponenController@getByCustomerActive');
                $router->get('getComponenSlip/{id}', 'SiteComponenController@getComponenSlip');
                // get data bpjs site config
                $router->get('getBpjsByCustomerCode/{id}', 'SiteComponenController@getBpjsByCustomerCode');
                // get data site config
                $router->post('getByConfigCode', 'SiteComponenController@getByConfigCode');
                // get data site config
                $router->get('getChangeScheduleByCustomerCode/{id}', 'SiteComponenController@getChangeScheduleByCustomerCode');
                // add data site config
                $router->post('add', 'SiteComponenController@add');
                // upload data site config
                $router->post('uploadComponenSite', 'SiteComponenController@uploadComponenSite');
                // edit data site config
                $router->post('edit', 'SiteComponenController@edit');
                $router->post('editStatus', 'SiteComponenController@editStatus');
                // pilih komponen awal
                $router->post('editSelected', 'SiteComponenController@editSelected');
                // edit data site config
                $router->post('delete', 'SiteComponenController@delete');
                // export data site config
                $router->post('exportData', 'SiteComponenController@exportData');
            });

            // router group for Slip Gaji
            $router->group(['prefix' => 'slipGaji'], function () use ($router) {
                // get data site config
                $router->get('show', 'SlipGajiController@show');
                $router->get('showKomponenforLoop/{id}', 'SlipGajiController@showKomponenforLoop');
                $router->post('getByCustomer', 'SlipGajiController@getByCustomer');
                // get data site config 
                $router->get('getByUsersId/{id}', 'SlipGajiController@getByUsersId');
                $router->get('getFinalByUsersId/{id}', 'SlipGajiController@getFinalByUsersId');
                $router->get('getNilaiBpjsBulan/{id}', 'SlipGajiController@getNilaiBpjsBulan');
                $router->get('getAllNilai/{id}/{slip_bulan}', 'SlipGajiController@getAllNilai');
                $router->get('getNilaiGaji/{id}', 'SlipGajiController@getNilaiGaji');
                $router->get('getAllNilaiCustomer/{customer_code}', 'SlipGajiController@getAllNilai');
                // getdata users id
                $router->get('getByCustomerCode/{id}', 'SlipGajiController@getByCustomerCode');
                // get data bpjs site config
                $router->get('getBpjsByCustomerCode/{id}', 'SlipGajiController@getBpjsByCustomerCode');
                // upload slip
                $router->post('uploadSlipGaji', 'SlipGajiController@UploadSlipGaji');
                $router->post('salaryProcees', 'SlipGajiController@salaryProcees');
                $router->post('uploadJamLembur', 'SlipGajiController@uploadJamLembur');
                $router->post('fillSlipGaji', 'SlipGajiController@fillSlipGaji');
                $router->post('UploadAttendeeSummary', 'SlipGajiController@UploadAttendeeSummary');
                // get data site config
                $router->get('getChangeScheduleByCustomerCode/{id}', 'SlipGajiController@getChangeScheduleByCustomerCode');
                // add data site config
                $router->post('add', 'SlipGajiController@add');
                // edit data site config
                $router->post('edit', 'SlipGajiController@edit');
                // reporting
                $router->post('delete', 'SlipGajiController@delete');
                $router->post('testQuery', 'SlipGajiController@testQuery');
                $router->post('tagihanBiayaOutsourcing', 'SlipGajiController@tagihanBiayaOutsourcing');
                $router->post('reportGajiBank', 'SlipGajiController@reportGajiBank');
                // export data site config
                $router->post('exportData', 'SlipGajiController@exportData');
                $router->post('ExportSalaryReview', 'SlipGajiController@ExportSalaryReview');
                $router->post('generatePdf', 'SlipGajiController@generatePdf');
                // get kehadiran gaji
                $router->post('getKehadiran', 'SlipGajiController@getKehadiran');
                $router->post('approveKehadiran', 'SlipGajiController@approveKehadiran');
                $router->post('getKehadiranGaji', 'SlipGajiController@getKehadiranGaji');
                $router->post('getLembur', 'SlipGajiController@getLembur');
                // hapus data perusahaan satu bulan
                $router->post('deleteSlip', 'SlipGajiController@deleteSlip');
                $router->post('deleteSlipSelected', 'SlipGajiController@deleteSlipSelected');
                // show data slip per customer
                $router->post('showByCustomer', 'SlipGajiController@showByCustomer');
            });

            // / router group for Site Bpjs
            $router->group(['prefix' => 'siteBpjs'], function () use ($router) {
                // get data site Bpjs
                $router->get('show', 'SiteBpjsController@show');
                // get data site Bpjs
                $router->get('getByCustomerCode/{id}', 'SiteBpjsController@getByCustomerCode');
                $router->get('getComponenByCustomerCode/{id}', 'SiteBpjsController@getComponenByCustomerCode');
                // get data site Bpjs
                $router->post('getByBpjsCode', 'SiteBpjsController@getByBpjsCode');
                // get data site Bpjs
                $router->get('getChangeScheduleByCustomerCode/{id}', 'SiteBpjsController@getChangeScheduleByCustomerCode');
                // add data site Bpjs
                $router->post('add', 'SiteBpjsController@add');
                // edit data site Bpjs
                $router->post('edit', 'SiteBpjsController@edit');
                // edit data site Bpjs
                $router->post('delete', 'SiteBpjsController@delete');
                // export data site Bpjs
                $router->post('exportData', 'SiteBpjsController@exportData');
            });
            // router group for Lembur
            $router->group(['prefix' => 'lembur'], function () use ($router) {
                // get data Lembur
                $router->get('show', 'LemburController@show');
                // get data Lembur
                $router->get('getByCustomerCode/{id}', 'LemburController@getByCustomerCode');
                // get data Lembur
                $router->post('getByBpjsCode', 'LemburController@getByBpjsCode');
                // get data Lembur
                $router->get('getChangeScheduleByCustomerCode/{id}', 'LemburController@getChangeScheduleByCustomerCode');
                // add data Lembur
                $router->post('add', 'LemburController@add');
                // edit data Lembur
                $router->post('edit', 'LemburController@edit');
                // edit data Lembur
                $router->post('delete', 'LemburController@delete');
                // export data Lembur
                $router->post('exportData', 'LemburController@exportData');
            });

            // router group for Position
            $router->group(['prefix' => 'position'], function () use ($router) {
                // get data Position
                $router->get('show', 'PositionController@show');
                // get data Position
                $router->get('getByCustomerCode/{id}', 'PositionController@getByCustomerCode');
                // get data Position
                $router->post('getByBpjsCode', 'PositionController@getByBpjsCode');
                // get data Position
                $router->get('getChangeScheduleByCustomerCode/{id}', 'PositionController@getChangeScheduleByCustomerCode');
                // add data Position
                $router->post('add', 'PositionController@add');
                // edit data Position
                $router->post('edit', 'PositionController@edit');
                // edit data Position
                $router->post('delete', 'PositionController@delete');
                // export data Position
                $router->post('exportData', 'PositionController@exportData');
                // export get code
                $router->get('getCode', 'PositionController@getCode');
            });

            // router Group for Visit
            $router->group(['prefix' => 'visit'], function () use ($router) {
                // add new Visit per 1 record
                $router->post('add', 'VisitController@add');
                // add new Visit per 1 record
                $router->get('checkVisit/{users_id}/{visit_date}', 'VisitController@checkVisit');
                // get data last in
                $router->post('getScheduleOut', 'VisitController@getScheduleOut');
                // edit new Visit per 1 record
                $router->post('edit', 'VisitController@edit');
                // get all data Visit
                $router->get('show', 'VisitController@show');
                // get by id data master cutoff
                $router->get('getByCustomerCode/{id}', 'VisitController@getByCustomerCode');
                // get data Visit by id
                $router->get('getById/{id}', 'VisitController@getById');
                // get one row by users id data Visit
                $router->get('getVisitByUsersId/{id}', 'VisitController@getVisitByUsersId');
                // get by id
                $router->get('getAllByUserId/{id}', 'VisitController@getAllByUserId');
                // get by users placement
                $router->get('getByUserId/{id}', 'VisitController@getByUserId');
                // get by date
                $router->post('getRekapVisitByDate', 'VisitController@getRekapVisitByDate');
                // get by periode
                $router->post('getVisitByPeriode', 'VisitController@getVisitByPeriode');
                // save image Visit
                $router->post('upload', 'VisitController@upload');
                // export excel
                $router->post('exportData', 'VisitController@exportData');
                // get summary record
                $router->post('getReportVisit', 'VisitController@getReportVisit');
                // get summary record for excel export
                $router->post('exportDataSummary', 'VisitController@exportDataSummary');
                // get template for upload
                $router->post('exportTemplate', 'VisitController@exportTemplate');
                // update kehadiran via web
                $router->post('updateViaWeb', 'VisitController@updateViaWeb');
                // soft delete kehadiran
                $router->post('delete', 'VisitController@delete');
            });

            // router Group for Morning Meeting
            $router->group(['prefix' => 'meeting'], function () use ($router) {
                // add new Visit per 1 record
                $router->post('add', 'MorningMeetingController@add');
                // edit new Visit per 1 record
                $router->post('edit', 'MorningMeetingController@edit');
                // get all data Visit
                $router->get('show', 'MorningMeetingController@show');
                // update kehadiran via web
                $router->post('updateViaWeb', 'MorningMeetingController@updateViaWeb');
                // soft delete kehadiran
                $router->post('delete', 'MorningMeetingController@delete');
                // save image Visit
                $router->post('upload', 'MorningMeetingController@upload');
                // get by date
                $router->post('getRekapMeetingByDate', 'MorningMeetingController@getRekapMeetingByDate');
                // get summary record
                $router->post('getReportMeeting', 'MorningMeetingController@getReportMeeting');
                // get by id
                $router->get('getByUserId/{id}', 'MorningMeetingController@getByUserId');
                // export excel
                $router->post('exportData', 'MorningMeetingController@exportData');
                // get summary record for excel export
                $router->post('exportDataSummary', 'MorningMeetingController@exportDataSummary');


                // add new Visit per 1 record
                $router->get('checkVisit/{users_id}/{visit_date}', 'MorningMeetingController@checkVisit');
                // get data last in
                $router->post('getScheduleOut', 'MorningMeetingController@getScheduleOut');
                // get by id data master cutoff
                $router->get('getByCustomerCode/{id}', 'MorningMeetingController@getByCustomerCode');
                // get data Visit by id
                $router->get('getById/{id}', 'MorningMeetingController@getById');
                // get one row by users id data Visit
                $router->get('getVisitByUsersId/{id}', 'MorningMeetingController@getVisitByUsersId');
                // get by periode
                $router->post('getVisitByPeriode', 'MorningMeetingController@getVisitByPeriode');
                // get template for upload
                $router->post('exportTemplate', 'MorningMeetingController@exportTemplate');
            });
        });
    });
});
