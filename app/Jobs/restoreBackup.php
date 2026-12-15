<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

use App\Events\BackupUpdated;
use App\Support\JobProgress;


class restoreBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

	private $backupName;
	
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($name)
    {
		$this->backupName = $name;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
		JobProgress::clearLog(createBackup::LOG_KEY);
		JobProgress::set(createBackup::LOG_KEY, ['status' => 'running']);

		sleep(2);
		$this->log("<center><h2>Backup-Wiederherstellung ".$this->backupName." beginnt...</h2>");
		$process = new Process(['bash', 'restore_backup', \Config::get('database.connections.mysql.username'), \Config::get('database.connections.mysql.password'), \Config::get('database.connections.mysql.database'), $this->backupName, base_path()]);
		$process->setWorkingDirectory(base_path());
		$process->run(function ($type, $buffer) {
		    if (Process::ERR === $type) {
		        //echo 'ERR > '.$buffer;
		    } else {
				$this->log($buffer);
		    }
		});
		$this->log("<center><br><h2>Backup ".$this->backupName." erfolgreich wiederhergestellt <i style='color:green' class='far fa-check-circle'></i></h2><br><a href='/backups'>zurück zum Backup Management</a></center>");
		JobProgress::set(createBackup::LOG_KEY, ['status' => 'completed']);
		return 0;
    }

	private function log(string $line): void
	{
		event(new BackupUpdated($line));
		JobProgress::appendLog(createBackup::LOG_KEY, $line);
	}
}
