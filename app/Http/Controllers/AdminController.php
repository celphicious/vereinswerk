<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Person;
use App\Member;
use App\User;
use App\Services\EnvWriter;
use App\Support\MailDispatchSettings;
use App\Support\MailSettings;
use App\Support\MailReportSettings;
use App\Support\SepaIbanSettings;
use App\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Redirect;
use Hash;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
	
	public function index(){
		return view('pages.admins',['admins' => User::all()]);
	}

	public function systemSettings()
	{
		// E-Mail-Versand: Werte aus der Datenbank (Setup-Assistent/diese Seite), sonst aus der Server-Konfiguration
		$mail = MailSettings::current();
		return view('pages.systemSettings', [
			'settings' => [
				'mail_mailer' => $mail['mailer'],
				'mail_host' => $mail['host'],
				'mail_port' => $mail['port'],
				'mail_encryption' => $mail['encryption'],
				'mail_username' => $mail['username'],
				'mail_password' => MailSettings::hasPassword() ? '1' : (config('mail.mailers.smtp.password') ? '1' : ''),
				'mail_from_address' => $mail['from_address'],
				'mail_from_name' => $mail['from_name'],
				'openai_api_key' => config('services.openai.api_key'),
				'openai_model' => config('services.openai.model'),
				'openai_base_url' => config('services.openai.base_url'),
				'mail_batch_enabled' => MailDispatchSettings::batchEnabled(),
				'mail_batch_size' => MailDispatchSettings::batchSize(),
				'mail_hourly_limit' => MailDispatchSettings::hourlyLimit(),
				'mail_test_mode' => MailReportSettings::testModeEnabled(),
				'mail_status_report_scope' => MailReportSettings::reportScope(),
				'sepa_creditor_id' => Setting::where('attribut', 'sepa_creditor_id')->value('wert'),
				'sepa_iban_checks' => SepaIbanSettings::checksEnabled(),
			],
			'reportRecipients' => MailReportSettings::recipients(),
		]);
	}

	public function updateSystemSettings(Request $request, EnvWriter $envWriter)
	{
		$request->validate([
			'mail_mailer' => ['required', 'in:smtp,log,sendmail,array'],
			'mail_host' => ['nullable', 'string', 'max:255'],
			'mail_port' => ['nullable', 'string', 'max:10'],
			'mail_encryption' => ['nullable', 'in:tls,ssl,none'],
			'mail_username' => ['nullable', 'string', 'max:255'],
			'mail_password' => ['nullable', 'string', 'max:255'],
			'mail_from_address' => ['nullable', 'email', 'max:255'],
			'mail_from_name' => ['nullable', 'string', 'max:255'],
			'openai_api_key' => ['nullable', 'string', 'max:500'],
			'openai_model' => ['nullable', 'string', 'max:100'],
			'openai_base_url' => ['nullable', 'string', 'max:255'],
			'mail_batch_enabled' => ['nullable', 'boolean'],
			'mail_batch_size' => ['nullable', 'integer', 'min:1', 'max:5000'],
			'mail_hourly_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
			'mail_test_mode' => ['nullable', 'boolean'],
			'mail_status_report_scope' => ['required', 'in:none,invoices,all'],
			'report_email' => ['nullable', 'array'],
			'report_email.*' => ['nullable', 'email', 'max:255'],
			'report_name' => ['nullable', 'array'],
			'report_name.*' => ['nullable', 'string', 'max:255'],
			'sepa_creditor_id' => ['nullable', 'string', 'max:35'],
			'sepa_iban_checks' => ['nullable', 'boolean'],
		]);

		MailDispatchSettings::update(
			$request->boolean('mail_batch_enabled'),
			(int) $request->input('mail_batch_size', 20),
			(int) $request->input('mail_hourly_limit', 0)
		);

		MailReportSettings::update(
			$request->boolean('mail_test_mode'),
			(string) $request->input('mail_status_report_scope', MailReportSettings::SCOPE_INVOICES)
		);

		MailReportSettings::syncRecipients(
			$request->input('report_email', []),
			$request->input('report_name', [])
		);

		SepaIbanSettings::update($request->boolean('sepa_iban_checks'));

		$sepaCreditor = Setting::where('attribut', 'sepa_creditor_id')->first();
		if ($sepaCreditor) {
			$sepaCreditor->wert = trim((string) $request->input('sepa_creditor_id', ''));
			$sepaCreditor->save();
		} else {
			$sepaCreditor = new Setting;
			$sepaCreditor->attribut = 'sepa_creditor_id';
			$sepaCreditor->wert = trim((string) $request->input('sepa_creditor_id', ''));
			$sepaCreditor->save();
		}

		// E-Mail-Einstellungen liegen in der Datenbank (Passwort verschlüsselt) – funktioniert auch ohne beschreibbare .env (Docker)
		MailSettings::save([
			'mailer' => $request->input('mail_mailer'),
			'host' => $request->input('mail_host'),
			'port' => $request->input('mail_port'),
			'encryption' => $request->input('mail_encryption'),
			'username' => $request->input('mail_username'),
			'from_address' => $request->input('mail_from_address'),
			'from_name' => $request->input('mail_from_name'),
		], $request->filled('mail_password') ? (string) $request->input('mail_password') : null);

		$values = [
			'OPENAI_MODEL' => $request->input('openai_model'),
			'OPENAI_BASE_URL' => $request->input('openai_base_url'),
		];

		if ($request->filled('openai_api_key')) {
			$values['OPENAI_API_KEY'] = $request->input('openai_api_key');
		}

		try {
			$envWriter->setMany($values);
			try {
				Artisan::call('config:clear');
			} catch (\Throwable $e) {
				// Config-Cache optional
			}
		} catch (\Throwable $e) {
			// E-Mail-/Systemeinstellungen sind bereits in der Datenbank gespeichert; nur die KI-Werte brauchen die .env
			return redirect()->route('systemSettings')
				->with('success', 'Systemeinstellungen gespeichert.')
				->with('error', 'Die OpenAI-Einstellungen konnten nicht in die .env geschrieben werden: '.$e->getMessage());
		}

		return redirect()->route('systemSettings')->with('success', 'Systemeinstellungen gespeichert.');
	}
	
	public function show($id){
		$person = Person::find($id);
		return view('pages.personshow',['data' => $person]);
	}

	public function edit($id){
        return view('pages.editAdmin',['admin' => User::find($id)]);
    }

    public function doEdit(Request $request, $id){
		if(!empty($request->password)){
			$request->validate([
				'password' => 'confirmed'
			]);
		}
		
        $admin = User::find($id);
		$admin->name = $request->name;
		$admin->email = $request->email;
		if (!empty($request->password)) {
			$admin->password = Hash::make($request->password);
		}

		$makeFinanzwart = $request->boolean('is_finanzwart');
		if ($makeFinanzwart) {
			User::query()->where('id', '!=', $admin->id)->update(['is_finanzwart' => false]);
			$admin->is_finanzwart = true;
		} else {
			$admin->is_finanzwart = false;
		}

        $admin->save();
        return redirect('admins')->with('success', 'Admin erfolgreich aktualisiert');
    }

    public function delete($id){
        User::find($id)->delete();
        return redirect('admins')->with('success', "Admin erfolgreich gelöscht!");
    }
}
