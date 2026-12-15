<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Storage;
use File;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use App\Jobs\createBackup;
use App\Jobs\restoreBackup;
use App\Support\JobProgress;

use Carbon\Carbon;


class BackupController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
	
    public function index(){								
		$files = Storage::disk('backups')->files(config("backup.backup.name"));
		arsort($files);
		$fitlered_files = array_filter($files, function($str){
		        return substr_compare($str, "zip", -3) === 0;
		    });
		return view('pages.backups',['files'=>$fitlered_files]);
	}
	
    public function backup(){	
		createBackup::dispatch();
		return view('pages.showBackupEcho');									
		
		/*echo "<html><head><link href='//netdna.bootstrapcdn.com/twitter-bootstrap/2.3.2/css/bootstrap-combined.no-icons.min.css' rel='stylesheet'><link href='//netdna.bootstrapcdn.com/font-awesome/3.2.1/css/font-awesome.css' rel='stylesheet'></head><body>";
		echo "<center><h2>Backup-Erstellung läuft...</h2>";

		$process = new Process(['bash','do_backup']);
		$process->setWorkingDirectory(base_path());
		$process->run(function ($type, $buffer) {
		    if (Process::ERR === $type) {
		        //echo 'ERR > '.$buffer;
		    } else {
		        echo $buffer."<br>";
		    }
		});		
				
		return redirect('backups')->with('success',"neues Backup erfolgreich erstellt!");*/
	}
	
	/**
	 * Live-Log für Backup-Erstellung/-Wiederherstellung per Polling –
	 * ersetzt den früheren, nie funktionierenden Echo/Websocket-Listener.
	 */
	public function backupLogStatus(){
		return response()->json([
			'status' => JobProgress::get(createBackup::LOG_KEY, ['status' => 'idle'])['status'] ?? 'idle',
			'lines' => JobProgress::getLog(createBackup::LOG_KEY),
		]);
	}

	public function download($backupName){
		return Storage::disk('backups')->download(config("backup.backup.name").'/'.$backupName);
	}
	
	public function upload(Request $request){
		$now = Carbon::now()->format('Y-m-d-H-i-s');
		if(substr_compare($request->file('backupFile')->getClientOriginalName(), ".zip", -4) === 0){
			$request->file('backupFile')->storeAs(config("backup.backup.name"),$now.".zip", 'backups');
			
	   		 return redirect('/backups')->with('success', 'Backup erfolgreich hochgeladen');
		}else{
   		 	return redirect('/backups')->with('error', 'Backup Upload schlug fehl: keine zip-Datei gewählt!');
		}
		
	}
	
    public function restore($name){
		restoreBackup::dispatch($name);
		return view('pages.showBackupEcho');	
				
		/*echo "<html><head><link href='//netdna.bootstrapcdn.com/twitter-bootstrap/2.3.2/css/bootstrap-combined.no-icons.min.css' rel='stylesheet'><link href='//netdna.bootstrapcdn.com/font-awesome/3.2.1/css/font-awesome.css' rel='stylesheet'></head><body>";
		echo "<center><h2>Backup-Wiederherstellung läuft...</h2>";

		$process = new Process(['./restore_club_db', \Config::get('database.connections.mysql.username'), \Config::get('database.connections.mysql.password'), \Config::get('database.connections.mysql.database'), $name, base_path()]);
		$process->setWorkingDirectory(base_path());
		$process->run(function ($type, $buffer) {
		    if (Process::ERR === $type) {
		        //echo 'ERR > '.$buffer;
		    } else {
		        echo $buffer."<br>";
		    }
		});	
				
		return redirect('backups')->with('success',"Backup ".$name." erfolgreich wiederhergestellt!");*/
	}
}
