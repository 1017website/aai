<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class CmsMaintenanceController extends Controller
{
    private const COMMANDS = [
        'migrate' => ['Perbarui skema database portal', ['--force' => true]],
        'optimize:clear' => ['Bersihkan cache konfigurasi dan tampilan', []],
        'storage:link' => ['Buat tautan untuk berkas publik', []],
    ];

    public function index()
    {
        return view('portal.cms.maintenance', [
            'commands' => self::COMMANDS,
            'enabled' => config('aai.cms_maintenance_enabled'),
            'storageLinked' => $this->publicStorageLinked(),
        ]);
    }

    public function run(Request $request)
    {
        abort_unless(config('aai.cms_maintenance_enabled'), 403);

        $data = $request->validate(['command' => ['required', Rule::in(array_keys(self::COMMANDS))]]);
        $command = $data['command'];
        $lock = fopen(storage_path('app/.cms-maintenance.lock'), 'c');
        abort_unless($lock, 503, 'Kunci pemeliharaan tidak dapat dibuka.');

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);

            return to_route('staff.cms.maintenance')->withErrors(['command' => 'Pemeliharaan sedang berjalan. Coba lagi setelah selesai.']);
        }

        try {
            if ($command === 'storage:link' && $this->publicStorageLinked()) {
                return to_route('staff.cms.maintenance')->with('status', 'Tautan penyimpanan publik sudah aktif.');
            }

            $exitCode = Artisan::call($command, self::COMMANDS[$command][1] + ['--no-interaction' => true]);
            $success = $exitCode === 0 && ($command !== 'storage:link' || $this->publicStorageLinked());
            Log::info('CMS menjalankan perintah pemeliharaan.', [
                'command' => $command,
                'staff_id' => $request->user()->getKey(),
                'success' => $success,
            ]);

            return to_route('staff.cms.maintenance')->with('maintenance_result', [
                'command' => $command,
                'success' => $success,
                'output' => mb_substr(trim(Artisan::output()), 0, 6000),
            ]);
        } catch (Throwable $error) {
            Log::warning('Perintah pemeliharaan CMS gagal.', [
                'command' => $command,
                'staff_id' => $request->user()->getKey(),
                'exception' => $error::class,
            ]);
            report($error);

            return to_route('staff.cms.maintenance')->withErrors(['command' => 'Perintah gagal dijalankan. Rinciannya tercatat di log aplikasi.']);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function publicStorageLinked(): bool
    {
        clearstatcache(true, public_path('storage'));
        $target = realpath(storage_path('app/public'));

        return $target !== false && realpath(public_path('storage')) === $target;
    }
}
