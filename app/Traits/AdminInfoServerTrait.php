<?php namespace App\Traits;

use Illuminate\Support\Facades\File;

trait AdminInfoServerTrait
{
    private function getServerLoadLinuxData()
    {
        // if (is_readable("/proc/stat"))
        // {
        //     $stats = @file_get_contents("/proc/stat");

        //     if ($stats !== false)
        //     {
        //         // Remove double spaces to make it easier to extract values with explode()
        //         $stats = preg_replace("/[[:blank:]]+/", " ", $stats);

        //         // Separate lines
        //         $stats = str_replace(array("\r\n", "\n\r", "\r"), "\n", $stats);
        //         $stats = explode("\n", $stats);

        //         // Separate values and find line for main CPU load
        //         foreach ($stats as $statLine)
        //         {
        //             $statLineData = explode(" ", trim($statLine));

        //             // Found!
        //             if
        //             (
        //                 (count($statLineData) >= 5) &&
        //                 ($statLineData[0] == "cpu")
        //             )
        //             {
        //                 return array(
        //                     $statLineData[1],
        //                     $statLineData[2],
        //                     $statLineData[3],
        //                     $statLineData[4],
        //                 );
        //             }
        //         }
        //     }
        // }

        return null;
    }

    // Returns server load in percent (just number, without percent sign)
    private function getServerLoad()
    {
        $load = null;

        // if (stristr(PHP_OS, "win"))
        // {
        //     $cmd = "wmic cpu get loadpercentage /all";
        //     @exec($cmd, $output);

        //     if ($output)
        //     {
        //         foreach ($output as $line)
        //         {
        //             if ($line && preg_match("/^[0-9]+\$/", $line))
        //             {
        //                 $load = $line;
        //                 break;
        //             }
        //         }
        //     }
        // }
        // else
        // {
        //     if (is_readable("/proc/stat"))
        //     {
        //         // Collect 2 samples - each with 1 second period
        //         // See: https://de.wikipedia.org/wiki/Load#Der_Load_Average_auf_Unix-Systemen
        //         $statData1 = $this->getServerLoadLinuxData();
        //         sleep(1);
        //         $statData2 = $this->getServerLoadLinuxData();

        //         if
        //         (
        //             (!is_null($statData1)) &&
        //             (!is_null($statData2))
        //         )
        //         {
        //             // Get difference
        //             $statData2[0] -= $statData1[0];
        //             $statData2[1] -= $statData1[1];
        //             $statData2[2] -= $statData1[2];
        //             $statData2[3] -= $statData1[3];

        //             // Sum up the 4 values for User, Nice, System and Idle and calculate
        //             // the percentage of idle time (which is part of the 4 values!)
        //             $cpuTime = $statData2[0] + $statData2[1] + $statData2[2] + $statData2[3];

        //             // Invert percentage to get CPU time, not idle time
        //             $load = 100 - ($statData2[3] * 100 / $cpuTime);
        //         }
        //     }
        // }

        return $load;
    }

    private function getServerMemoryUsage($getPercentage=true)
    {
        $memoryTotal = null;
        $memoryFree = null;

        // if (stristr(PHP_OS, "win")) {
        //     // Get total physical memory (this is in bytes)
        //     $cmd = "wmic ComputerSystem get TotalPhysicalMemory";
        //     @exec($cmd, $outputTotalPhysicalMemory);

        //     // Get free physical memory (this is in kibibytes!)
        //     $cmd = "wmic OS get FreePhysicalMemory";
        //     @exec($cmd, $outputFreePhysicalMemory);

        //     if ($outputTotalPhysicalMemory && $outputFreePhysicalMemory) {
        //         // Find total value
        //         foreach ($outputTotalPhysicalMemory as $line) {
        //             if ($line && preg_match("/^[0-9]+\$/", $line)) {
        //                 $memoryTotal = $line;
        //                 break;
        //             }
        //         }

        //         // Find free value
        //         foreach ($outputFreePhysicalMemory as $line) {
        //             if ($line && preg_match("/^[0-9]+\$/", $line)) {
        //                 $memoryFree = $line;
        //                 $memoryFree *= 1024;  // convert from kibibytes to bytes
        //                 break;
        //             }
        //         }
        //     }
        // }
        // else
        // {
        //     if (is_readable("/proc/meminfo"))
        //     {
        //         $stats = @file_get_contents("/proc/meminfo");

        //         if ($stats !== false) {
        //             // Separate lines
        //             $stats = str_replace(array("\r\n", "\n\r", "\r"), "\n", $stats);
        //             $stats = explode("\n", $stats);

        //             // Separate values and find correct lines for total and free mem
        //             foreach ($stats as $statLine) {
        //                 $statLineData = explode(":", trim($statLine));

        //                 //
        //                 // Extract size (TODO: It seems that (at least) the two values for total and free memory have the unit "kB" always. Is this correct?
        //                 //

        //                 // Total memory
        //                 if (count($statLineData) == 2 && trim($statLineData[0]) == "MemTotal") {
        //                     $memoryTotal = trim($statLineData[1]);
        //                     $memoryTotal = explode(" ", $memoryTotal);
        //                     $memoryTotal = $memoryTotal[0];
        //                     $memoryTotal *= 1024;  // convert from kibibytes to bytes
        //                 }

        //                 // Free memory
        //                 if (count($statLineData) == 2 && trim($statLineData[0]) == "MemFree") {
        //                     $memoryFree = trim($statLineData[1]);
        //                     $memoryFree = explode(" ", $memoryFree);
        //                     $memoryFree = $memoryFree[0];
        //                     $memoryFree *= 1024;  // convert from kibibytes to bytes
        //                 }
        //             }
        //         }
        //     }
        // }

        // if (is_null($memoryTotal) || is_null($memoryFree)) {
        //     return null;
        // } else {
        //     if ($getPercentage) {
        //         return (100 - ($memoryFree * 100 / $memoryTotal));
        //     } else {
        //         return array(
        //             "total" => $memoryTotal,
        //             "free" => $memoryFree,
        //         );
        //     }
        // }
    }

    private function getNiceFileSize($bytes, $binaryPrefix=true) 
    {
        if ($binaryPrefix) {
            $unit=array('B','KiB','MiB','GiB','TiB','PiB');
            if ($bytes==0) return '0 ' . $unit[0];
            return @round($bytes/pow(1024,($i=floor(log($bytes,1024)))),2) .' '. (isset($unit[$i]) ? $unit[$i] : 'B');
        } else {
            $unit=array('B','KB','MB','GB','TB','PB');
            if ($bytes==0) return '0 ' . $unit[0];
            return @round($bytes/pow(1000,($i=floor(log($bytes,1000)))),2) .' '. (isset($unit[$i]) ? $unit[$i] : 'B');
        }
    }
    
    /**
     * Depolama istatistikleri: dosya sayısı ve toplam boyut (bayt).
     *
     * Bu sunucuda public/storage altında 35.000+ dosya var ve PHP'nin dosya
     * gezgini her birini ayrı ayrı stat'lediği için tam tarama ~29 SANİYE
     * sürüyor (shell_exec kapalı, du kullanılamıyor). Önceden 30 dakikalık
     * önbellek vardı; süre dolduğunda panele ilk giren kişi bu 29 saniyeyi
     * bekliyordu.
     *
     * Artık tarama isteği HİÇ bekletmiyor:
     *   - önbellek tazeyse doğrudan dönülür,
     *   - bayatsa son bilinen değer anında döner ve tarama yanıt
     *     gönderildikten SONRA çalışır,
     *   - aynı anda birden fazla tarama başlamasın diye kilit konur.
     *
     * @return array{count: int, bytes: int}
     */
    private function storageStats(): array
    {
        // Testlerde kapanış işlevi uygulama yok edildikten sonra çalışıp hata verir; dosya taraması da gereksizdir.
        if (app()->runningUnitTests()) {
            return ['count' => 0, 'bytes' => 0];
        }

        $cache = \Illuminate\Support\Facades\Cache::class;

        $taze = $cache::get('admin:storage_stats');
        if (is_array($taze)) {
            return $taze;
        }

        $sonBilinen = $cache::get('admin:storage_stats:last');

        // Tazeleme zaten çalışıyorsa tekrar başlatma.
        if (! $cache::get('admin:storage_stats:running')) {
            $cache::put('admin:storage_stats:running', true, now()->addMinutes(15));

            register_shutdown_function(function () use ($cache) {
                // Yanıtı istemciye bırak, taramayı ondan sonra yap.
                if (function_exists('litespeed_finish_request')) {
                    @litespeed_finish_request();
                } elseif (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }

                try {
                    @set_time_limit(300);
                    $adet = 0;
                    $boyut = 0;

                    foreach (File::allFiles(public_path('storage')) as $file) {
                        $adet++;
                        $boyut += $file->getSize();
                    }

                    $deger = ['count' => $adet, 'bytes' => $boyut];
                    $cache::put('admin:storage_stats', $deger, now()->addHours(24));
                    $cache::forever('admin:storage_stats:last', $deger);
                } catch (\Throwable $e) {
                    // sessiz geç — panel yine son bilinen değeri gösterir
                } finally {
                    $cache::forget('admin:storage_stats:running');
                }
            });
        }

        return is_array($sonBilinen) ? $sonBilinen : ['count' => 0, 'bytes' => 0];
    }

    private function getSizeAllFiles() 
    {
        return number_format($this->storageStats()['bytes'] / 1048576, 2);
    }

    private function countAllFiles() 
    {
        return $this->storageStats()['count'];
    }

}