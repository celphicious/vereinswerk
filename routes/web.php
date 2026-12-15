<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Redis;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\MailTemplateController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\PaymentMatchController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\SelfServiceController;
use App\Http\Controllers\SepaMandateController;
use App\Http\Controllers\ContributionChangeController;
use App\Http\Controllers\MemberTypeController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Auth\ConfirmPasswordController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the application bootstrap within a group which
| contains the "web" middleware group.
|
*/

// Web-Setup-Assistent (Token-geschützt, nach Abschluss gesperrt; siehe Middleware SetupAccess)
Route::get('/setup-required', [SetupController::class, 'required'])->name('setup.required');
Route::middleware(['setup.access', 'throttle:60,1'])->prefix('setup')->name('setup.')->group(function () {
    Route::get('/', [SetupController::class, 'show'])->name('index');
    Route::get('/derive', [SetupController::class, 'derive'])->name('derive');
    Route::post('/mail/test', [SetupController::class, 'testMail'])->name('mail.test');
    Route::post('/finish', [SetupController::class, 'finish'])->name('finish');
    Route::get('/{step}', [SetupController::class, 'show'])->name('step');
    Route::post('/{step}', [SetupController::class, 'store'])->name('save');
});

// Authentication Routes
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

// Registration Routes
Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [RegisterController::class, 'register']);

// Password Reset Routes
Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

// Email Verification Routes
Route::get('email/verify', [VerificationController::class, 'show'])->name('verification.notice');
Route::get('email/verify/{id}/{hash}', [VerificationController::class, 'verify'])->name('verification.verify');
Route::post('email/resend', [VerificationController::class, 'resend'])->name('verification.resend');

// Password Confirmation Routes
Route::get('password/confirm', [ConfirmPasswordController::class, 'showConfirmForm'])->name('password.confirm');
Route::post('password/confirm', [ConfirmPasswordController::class, 'confirm']);

Route::get('/sessionReset', [HomeController::class, 'sessionReset'])->name('sessionReset');

Route::get('/', [HomeController::class, 'index']);
Route::get('/home', [HomeController::class, 'index'])->name('home');

Route::get('/admins', [AdminController::class, 'index'])->name('admins');
Route::get('/systemSettings', [AdminController::class, 'systemSettings'])->name('systemSettings');
Route::post('/systemSettings', [AdminController::class, 'updateSystemSettings'])->name('systemSettings.update');
// Erscheinungsbild (Farbschema, Logo, Vereinsname)
Route::get('/appearance', [AppearanceController::class, 'index'])->name('appearance');
Route::get('/appearance/derive', [AppearanceController::class, 'derive'])->name('appearance.derive');
Route::post('/appearance/theme', [AppearanceController::class, 'saveTheme'])->name('appearance.theme');
Route::post('/appearance/theme/reset', [AppearanceController::class, 'resetTheme'])->name('appearance.reset');
Route::post('/appearance/branding', [AppearanceController::class, 'saveBranding'])->name('appearance.branding');

Route::get('/editAdmin/{id}', [AdminController::class, 'edit'])->name('editAdmin');
Route::post('/doEditAdmin/{id}', [AdminController::class, 'doEdit']);
Route::get('/delAdmin/{id}', [AdminController::class, 'delete']);

//ajax for members
Route::get('/mem-normal', [MemberController::class, 'listNormal'])->name('mem-normal');
Route::get('/mem-deb', [MemberController::class, 'listDeb'])->name('mem-deb');
Route::get('/mem-new', [MemberController::class, 'listNew'])->name('mem-new');
Route::get('/mem-kred', [MemberController::class, 'listKred'])->name('mem-kred');

Route::get('/debkreds', [MemberController::class, 'debkreds'])->name('debkreds');

//ajax for bills
Route::get('/get-bills', [BillingController::class, 'listBills'])->name('get-bills');
//ajax for mails
Route::get('/get-mails', [DispatchController::class, 'listMails'])->name('get-mails');

Route::get('/new-mem', function () {
    return redirect()->to(route('members').'#neuanmeldungen');
});
Route::get('/members', [MemberController::class, 'index'])->name('members');
Route::get('/createMember/{membertype?}', [MemberController::class, 'create'])->name('createMember');
Route::get('/reload-captcha', [MemberController::class, 'reloadCaptcha']);
Route::post('/doCreateMember', [MemberController::class, 'doCreate']);
Route::get('/editMember/{id}', [MemberController::class, 'edit']);
Route::post('/doEditMember/{id}', [MemberController::class, 'doEdit']);
Route::get('/delMember/{id}', [MemberController::class, 'delete']);
Route::post('/members/{id}/confirm-cancellation', [MemberController::class, 'confirmCancellation'])->name('members.confirmCancellation');
Route::post('/members/{id}/self-service-links', [MemberController::class, 'sendSelfServiceLinks'])->name('members.selfServiceLinks');
Route::post('/members/{id}/resend-welcome', [MemberController::class, 'resendWelcomeMail'])->name('members.resendWelcome');
Route::get('/pdfview/{id}', [MemberController::class, 'pdfview'])->name('pdfview');

Route::get('/showPerson/{id}', [PersonController::class, 'show']);
Route::get('/createPerson/{id}', [PersonController::class, 'create']);
Route::post('/doCreatePerson', [PersonController::class, 'doCreate']);
Route::get('/editPerson/{id}', [PersonController::class, 'edit']);
Route::post('/doEditPerson/{id}', [PersonController::class, 'doEdit']);
Route::get('/delPerson/{id}', [PersonController::class, 'delete']);

Route::post('/previewMail', [DispatchController::class, 'previewMail'])->name('previewMail');
Route::post('/draftAiMail', [DispatchController::class, 'draftAiMail'])->name('draftAiMail');
Route::get('/dispatch', [DispatchController::class, 'index'])->name('dispatch');
Route::post('/dispatch/layout', [DispatchController::class, 'updateMailLayout'])->name('dispatch.layout');
Route::get('/dispatchCockpit', [MailTemplateController::class, 'cockpit'])->name('dispatchCockpit');
Route::get('/mailTemplates', [MailTemplateController::class, 'index'])->name('mailTemplates');
Route::get('/mailTemplates/create', [MailTemplateController::class, 'create'])->name('mailTemplates.create');
Route::get('/mailTemplates/{id}/edit', [MailTemplateController::class, 'edit'])->name('mailTemplates.edit');
Route::post('/mailTemplates/preview', [MailTemplateController::class, 'preview'])->name('mailTemplates.preview');
Route::post('/mailTemplates', [MailTemplateController::class, 'store'])->name('mailTemplates.store');
Route::post('/mailTemplates/{id}', [MailTemplateController::class, 'update'])->name('mailTemplates.update');
Route::post('/mailTemplates/{id}/delete', [MailTemplateController::class, 'destroy'])->name('mailTemplates.destroy');
Route::post('/sendTestMail', [DispatchController::class, 'sendTestMail'])->name('sendTestMail');
Route::post('/sendMail', [DispatchController::class, 'sendMail'])->name('sendMail');
Route::get('/mailStatus', [DispatchController::class, 'mailStatus'])->name('mailStatus');
Route::get('/showMail/{id}', [DispatchController::class, 'showMail'])->name('showMail');
Route::post('/approveMail/{id}', [DispatchController::class, 'approveMail'])->name('approveMail');
Route::post('/cancelMailApproval/{id}', [DispatchController::class, 'cancelMailApproval'])->name('cancelMailApproval');
Route::get('resendAsNew/{id}', [DispatchController::class, 'resend'])->name('resendAsNew');

Route::get('/billing', [BillingController::class, 'index'])->name('billing');
Route::get('/openItems', [BillingController::class, 'openItems'])->name('openItems');
Route::post('/markBillPaid/{id}', [BillingController::class, 'markBillPaid'])->name('markBillPaid');
Route::post('/sendReminder/{id}', [BillingController::class, 'sendReminder'])->name('sendReminder');
Route::post('/sendPreDueReminder/{id}', [BillingController::class, 'sendPreDueReminder'])->name('sendPreDueReminder');
Route::post('/openItems/batch', [BillingController::class, 'batchOpenItems'])->name('openItems.batch');
Route::post('/openItems/preDueBatch', [BillingController::class, 'sendPreDueRemindersBatch'])->name('openItems.preDueBatch');

Route::get('/sepaMandates', [SepaMandateController::class, 'index'])->name('sepaMandates');
Route::post('/members/{memberId}/sepaMandates', [SepaMandateController::class, 'store'])->name('sepaMandates.store');
Route::post('/sepaMandates/{id}', [SepaMandateController::class, 'update'])->name('sepaMandates.update');
Route::post('/sepaMandates/{id}/delete', [SepaMandateController::class, 'destroy'])->name('sepaMandates.destroy');

Route::get('/contributionChanges', [ContributionChangeController::class, 'index'])->name('contributionChanges');
Route::post('/members/{memberId}/contributionChanges', [ContributionChangeController::class, 'store'])->name('contributionChanges.store');
Route::post('/contributionChanges/{id}/cancel', [ContributionChangeController::class, 'cancel'])->name('contributionChanges.cancel');
Route::post('/contributionChanges/applyDue', [ContributionChangeController::class, 'applyDue'])->name('contributionChanges.applyDue');
Route::get('/paymentMatch', [PaymentMatchController::class, 'index'])->name('paymentMatch');
Route::post('/paymentMatch/import', [PaymentMatchController::class, 'import'])->name('paymentMatch.import');
Route::post('/paymentMatch/confirm/{id}', [PaymentMatchController::class, 'confirm'])->name('paymentMatch.confirm');
Route::post('/paymentMatch/ignore/{id}', [PaymentMatchController::class, 'ignore'])->name('paymentMatch.ignore');
Route::post('/createBill', [BillingController::class, 'createBill'])->name('createBill');
Route::post('/createDBill', [BillingController::class, 'createDBill'])->name('createDBill');
Route::post('/createKBill', [BillingController::class, 'createKBill'])->name('createKBill');
Route::get('/editBill/{id}', [BillingController::class, 'editBill'])->name('editBill');
Route::get('/delBill/{id}', [BillingController::class, 'delBill'])->name('delBill');
Route::post('/stornoBill/{id}', [BillingController::class, 'stornoBill'])->name('stornoBill');
Route::post('/doEditBillData', [BillingController::class, 'doEditBillData'])->name('doEditBillData');
Route::post('/rebuildBill', [BillingController::class, 'rebuildBill'])->name('rebuildBill');
Route::post('/uploadBill', [BillingController::class, 'uploadBill'])->name('uploadBill');
Route::get('/loadBill/{fileName}', [BillingController::class, 'loadBill'])->name('loadBill');
// Beiträge werden jetzt je Mitgliedsart verwaltet (alte Beitragsseite leitet um)
Route::get('/editFees', [MemberTypeController::class, 'legacyFees'])->name('editFees');
Route::get('/memberTypes', [MemberTypeController::class, 'index'])->name('memberTypes');
Route::get('/memberTypes/create', [MemberTypeController::class, 'create'])->name('memberTypes.create');
Route::post('/memberTypes', [MemberTypeController::class, 'store'])->name('memberTypes.store');
Route::post('/memberTypes/reorder', [MemberTypeController::class, 'reorder'])->name('memberTypes.reorder');
Route::post('/memberTypes/preset', [MemberTypeController::class, 'applyPreset'])->name('memberTypes.preset');
Route::get('/memberTypes/{id}/edit', [MemberTypeController::class, 'edit'])->name('memberTypes.edit');
Route::post('/memberTypes/{id}', [MemberTypeController::class, 'update'])->name('memberTypes.update');
Route::post('/memberTypes/{id}/move', [MemberTypeController::class, 'move'])->name('memberTypes.move');
Route::post('/memberTypes/{id}/toggle', [MemberTypeController::class, 'toggleActive'])->name('memberTypes.toggle');
Route::post('/memberTypes/{id}/delete', [MemberTypeController::class, 'destroy'])->name('memberTypes.destroy');
Route::get('/editRNumbers', [BillingController::class, 'editRNumbers'])->name('editRNumbers');
Route::post('/doEditRNumbers', [BillingController::class, 'doEditRNumbers'])->name('doEditRNumbers');
Route::get('/editBillSettings', [BillingController::class, 'editBillSettings'])->name('editBillSettings');
Route::post('/doEditBillSettings', [BillingController::class, 'doBillSettings'])->name('doEditBillSettings');
Route::get('/editAccounts', [BillingController::class, 'editAccounts'])->name('editAccounts');
Route::post('/doEditAccount', [BillingController::class, 'doEditAccounts'])->name('doEditAccounts');

Route::get('/getRN', [BillingController::class, 'getRN'])->name('getRN');

Route::get('/journal', [BookingController::class, 'index'])->name('journal');
Route::get('/listBooks', [BookingController::class, 'listBookings'])->name('listBooks');
Route::post('/kreditorBooking', [BookingController::class, 'createKreditorBooking'])->name('kreditorBooking');
Route::get('/exportJournal/{datefrom}/{dateto}/{format?}', [BookingController::class, 'exportBookings'])->name('exportJournal');
Route::get('/validateJournal/{datefrom}/{dateto}', [BookingController::class, 'validateJournal'])->name('validateJournal');

Route::get('/backups', [BackupController::class, 'index'])->name('backups');
Route::get('/restore/{name}', [BackupController::class, 'restore'])->name('restore');
Route::get('/doBackup', [BackupController::class, 'backup'])->name('backup');
Route::post('/uploadBackup', [BackupController::class, 'upload'])->name('uploadBackup');
Route::get('/downloadBackup/{backupName}', [BackupController::class, 'download'])->name('downloadBackup');
Route::get('/backupLogStatus', [BackupController::class, 'backupLogStatus'])->name('backupLogStatus');

Route::post('/calcBill', [BillingController::class, 'calcBill']);
Route::get('/billGenerationStatus', [BillingController::class, 'billGenerationStatus'])->name('billGenerationStatus');
Route::post('/billGenerationReset', [BillingController::class, 'billGenerationReset'])->name('billGenerationReset');
Route::get('/loadBillArchive/{year}/{type}', [BillingController::class, 'loadBillArchive']);
Route::post('/printStickers', [BillingController::class, 'printStickers'])->name('printStickers');

Route::post('/saveSettings', [BillingController::class, 'saveSettings'])->name('saveSettings');

Route::get('/documents', [DocumentController::class, 'index'])->name('documents');
Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('/documents/{id}/download', [DocumentController::class, 'download'])->name('documents.download');
Route::post('/documents/{id}/delete', [DocumentController::class, 'destroy'])->name('documents.destroy');
Route::post('/documents/{id}/togglePublic', [DocumentController::class, 'togglePublic'])->name('documents.togglePublic');

Route::get('/tasks', [TaskController::class, 'index'])->name('tasks');
Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
Route::post('/tasks/{id}/resolve', [TaskController::class, 'resolve'])->name('tasks.resolve');
Route::post('/tasks/{id}/reopen', [TaskController::class, 'reopen'])->name('tasks.reopen');
Route::post('/tasks/{id}/confirm-cancellation', [TaskController::class, 'confirmCancellation'])->name('tasks.confirmCancellation');
Route::post('/tasks/data-quality', [TaskController::class, 'runDataQuality'])->name('tasks.dataQuality');
Route::post('/tasks/change-requests/{id}', [TaskController::class, 'reviewChangeRequest'])->name('tasks.reviewChange');

Route::get('/selbstauskunft/{token}', [SelfServiceController::class, 'show'])->name('selfService.show');
Route::post('/selbstauskunft/{token}', [SelfServiceController::class, 'store'])->name('selfService.store');
Route::post('/selbstauskunft/{token}/sepa/otp', [SelfServiceController::class, 'requestSepaIssueOtp'])->name('selfService.sepa.issueOtp');
Route::post('/selbstauskunft/{token}/sepa/confirm', [SelfServiceController::class, 'confirmSepaIssue'])->name('selfService.sepa.issueConfirm');
Route::post('/selbstauskunft/{token}/sepa/revoke-otp', [SelfServiceController::class, 'requestSepaRevokeOtp'])->name('selfService.sepa.revokeOtp');
Route::post('/selbstauskunft/{token}/sepa/revoke-confirm', [SelfServiceController::class, 'confirmSepaRevoke'])->name('selfService.sepa.revokeConfirm');
Route::get('/selbstauskunft/{token}/dokument/{id}', [SelfServiceController::class, 'downloadPublicDocument'])->name('selfService.document');
