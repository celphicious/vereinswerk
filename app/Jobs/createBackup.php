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


class createBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

	public const LOG_KEY = 'backup_log';

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
      
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
		JobProgress::clearLog(self::LOG_KEY);
		JobProgress::set(self::LOG_KEY, ['status' => 'running']);

		sleep(2);
		$this->log("<center><h2>Backup-Erstellung beginnt...</h2>");
		$process = new Process(['bash','do_backup'], null, ['PHP_BIN' => PHP_BINARY]);
		$process->setWorkingDirectory(base_path());
		$process->setTimeout(600);
		$process->run(function ($type, $buffer) {
			$this->log($buffer);
		});

		if (!$process->isSuccessful()) {
			$this->log("<center><br><h2>Backup fehlgeschlagen <i style='color:red' class='far fa-times-circle'></i></h2><br><a href='/backups'>zurück zum Backup Management</a></center>");
			JobProgress::set(self::LOG_KEY, ['status' => 'failed']);
			throw new ProcessFailedException($process);
		}

		$this->log("<center><br><h2>Backup erfolgreich abgeschlossen <i style='color:green' class='far fa-check-circle'></i></h2><br><a href='/backups'>zurück zum Backup Management</a></center>");
		JobProgress::set(self::LOG_KEY, ['status' => 'completed']);
		return 0;
    }

	private function log(string $line): void
	{
		event(new BackupUpdated($line));
		JobProgress::appendLog(self::LOG_KEY, $line);
	}
}
