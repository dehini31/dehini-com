<?php
/**
 * Second serveur des suites Between Us (drapeau IMPACT_BETWEEN_US_ENABLED activé, même base que le
 * serveur principal de run.sh). Chaque suite a le sien : port, dossier et journal propres, jamais partagés,
 * pour qu'un serveur resté vivant ne puisse plus fausser la suite suivante.
 *
 * Cycle de vie garanti : `setsid` place le serveur (maître + workers PHP_CLI_SERVER_WORKERS) dans son propre
 * groupe de processus, et register_shutdown_function() — l'équivalent de « finally » au niveau d'un script,
 * exécuté aussi après une erreur fatale, une exception non attrapée ou exit() — tue ce groupe entier.
 * Un serveur déjà présent sur le port fait échouer la suite tout de suite plutôt que de tester l'ancien.
 */
declare(strict_types=1);

function server2_copy(string $src, string $dst): void
{
    mkdir($dst, 0777, true);
    foreach (scandir($src) as $e) {
        if ($e === '.' || $e === '..' || str_starts_with($e, 'public_html-')) continue;
        is_dir("$src/$e") ? server2_copy("$src/$e", "$dst/$e") : copy("$src/$e", "$dst/$e");
    }
}

function server2_stop(int $pid): void
{
    if ($pid <= 0) return;
    shell_exec("kill -TERM -$pid 2>/dev/null; kill -TERM $pid 2>/dev/null");
    for ($i = 0; $i < 20 && trim((string) shell_exec("ps -o pid= -g $pid 2>/dev/null")) !== ''; $i++) usleep(100000);
    shell_exec("kill -KILL -$pid 2>/dev/null");
}

/** Démarre le serveur de la suite $name sur $port ($ourImpact : Our Impact allumé aussi ; $extra : lignes PHP
 * ajoutées à config.php, ex. un interrupteur éteint) ; renvoie l'URL de son api.php. */
function server2_start(string $DIR, string $DBP, int $port, string $name, bool $ourImpact = false, string $extra = ''): string
{
    $sock = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.5);
    if ($sock) {
        fclose($sock);
        fwrite(STDERR, "Le port $port est déjà utilisé (serveur resté vivant ?) : suite $name arrêtée.\n");
        exit(2);
    }
    $root = "$DIR/public_html-$name";
    if (is_dir($root)) {
        if (PHP_OS_FAMILY === 'Windows') throw new RuntimeException('Use a fresh test directory on Windows');
        shell_exec('rm -rf ' . escapeshellarg($root));
    }
    server2_copy("$DIR/public_html", $root);
    file_put_contents("$root/impact/config.php", "<?php\ndefine('IMPACT_DB_PATH', " . var_export($DBP, true) . ");\n"
        . "define('IMPACT_SITE_URL', 'http://127.0.0.1:$port/impact/');\ndefine('IMPACT_BETWEEN_US_ENABLED', true);\n"
        // Our Impact a son propre interrupteur (reporté) : allumé seulement pour les suites qui le testent.
        . ($ourImpact ? "define('IMPACT_OUR_IMPACT_ENABLED', true);\n" : '') . $extra);
    if (PHP_OS_FAMILY === 'Windows') {
        // Local regression harness only; Windows PHP has a single CLI worker.
        $process = proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",'-t',$root],
            [0=>['file','NUL','r'],1=>['file',"$DIR/server-$name.log",'a'],2=>['file',"$DIR/server-$name.log",'a']],
            $pipes,null,null,['bypass_shell'=>true]);
        if (!is_resource($process)) throw new RuntimeException('Cannot start fixture server');
        register_shutdown_function(static function() use ($process): void {
            proc_terminate($process);
            proc_close($process);
        });
    } else {
        $cmd = sprintf('PHP_CLI_SERVER_WORKERS=2 setsid php -S 127.0.0.1:%d -t %s > %s 2>&1 < /dev/null & echo $!',
            $port, escapeshellarg($root), escapeshellarg("$DIR/server-$name.log"));
        $pid = (int) trim((string) shell_exec($cmd));
        register_shutdown_function('server2_stop', $pid);
    }
    // timeout (run.sh) et Ctrl-C envoient un signal : sans gestionnaire, PHP s'arrête sans exécuter les
    // fonctions d'arrêt ; exit() depuis le gestionnaire les exécute (run.sh balaie aussi les ports en secours).
    if (function_exists('pcntl_signal')) {
        pcntl_async_signals(true);
        foreach ([SIGTERM, SIGINT, SIGHUP] as $sig) pcntl_signal($sig, function () { exit(124); });
    }
    $api = "http://127.0.0.1:$port/impact/api.php";
    for ($i = 0; $i < 50; $i++) {
        if (@file_get_contents("$api?action=me") !== false) return $api;
        usleep(100000);
    }
    fwrite(STDERR, "Le serveur de la suite $name ne répond pas sur le port $port.\n");
    exit(2);
}
