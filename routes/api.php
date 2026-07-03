<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CompanyFileController;
use App\Http\Controllers\CompanyInternationalExperienceController;
use App\Http\Controllers\CompanyMemberGcpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductCompanyController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {

    Route::get('/', function () {
        return response()->json(['status' => 'ok']);
    });

    // Rotas da Home
    Route::prefix('home')->group(function () {
        Route::controller(HomeController::class)->group(function () {

            // Busca de Produtos na Home
            Route::get('/search/products', 'products');
            Route::get('/search/products/latest', 'showLastProducts');

            // Busca Companies
            Route::get('/search/companies', 'companies');

            // Catálogos na Home
            Route::get('/catalogs', 'catalogs');
        });
    });

    // Rotas da Company
    Route::prefix('company')->group(function () {
        Route::controller(ProductCompanyController::class)->group(function () {

            // Produtos oferecidos pela empresa
            Route::get('/{companyId}/products', 'products')->whereNumber('companyId');
        });

        Route::controller(CompanyFileController::class)->group(function () {

            // Certificações da empresa
            Route::get('/{companyId}/company_files', 'companyFiles')->whereNumber('companyId');
        });

        Route::controller(CompanyMemberGcpController::class)->group(function () {

            // Membros da empresa
            Route::get('/{companyId}/company_owner', 'companyOwnerMember')->whereNumber('companyId');
        });

        Route::controller(CompanyInternationalExperienceController::class)->group(function () {

            // Experiências internacionais da empresa
            Route::get('/{companyId}/international_experiences', 'companyInternationalExperiences')->whereNumber('companyId');
        });
    });

    // Rotas do catálogo
    Route::prefix('exhibitors')->group(function () {
        Route::controller(CatalogController::class)->group(function () {

            // Catálogos
            Route::get('/catalogs', 'index');
            Route::get('/catalogs/{catalogId}', 'showCompanies')->whereNumber('catalogId');
        });
    });
});
