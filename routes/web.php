<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

// お問い合わせ入力画面
Route::get('/', [ContactController::class, 'index']);

// お問い合わせ確認画面
Route::post('/contacts/confirm', [ContactController::class, 'confirm']);

// お問い合わせ保存
Route::post('/contacts', [ContactController::class, 'store']);

// お問い合わせ完了画面
Route::get('/thanks', function () {
    return view('contact.thanks');
});

Route::middleware('auth')->group(function () {
    // お問い合わせ管理
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::get('/admin/contacts/{contact}', [AdminController::class, 'show'])->name('admin.contacts.show');
    Route::delete('/admin/contacts/{contact}', [AdminController::class, 'destroy'])->name('admin.contacts.destroy');

    // CSVエクスポート
    Route::get('/contacts/export', [ContactController::class, 'export'])->name('contacts.export');

    // タグ管理
    Route::post('/admin/tags', [TagController::class, 'store'])->name('admin.tags.store');
    Route::get('/admin/tags/{tag}/edit', [TagController::class, 'edit'])->name('admin.tags.edit');
    Route::put('/admin/tags/{tag}', [TagController::class, 'update'])->name('admin.tags.update');
    Route::delete('/admin/tags/{tag}', [TagController::class, 'destroy'])->name('admin.tags.destroy');
});
