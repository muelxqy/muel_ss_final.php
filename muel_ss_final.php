<?php

declare(strict_types=1);

/**
 * Muel SS - Scanner Android
 * Versão Independente
 */

const C = [
    'rst'      => "\e[0m",
    'bold'     => "\e[1m",
    'branco'   => "\e[97m",
    'cinza'    => "\e[37m",
    'preto'    => "\e[30m\e[1m",
    'vermelho' => "\e[91m",
    'verde'    => "\e[92m",
    'fverde'   => "\e[32m",
    'amarelo'  => "\e[93m",
    'laranja'  => "\e[38;5;208m",
    'azul'     => "\e[34m",
    'ciano'    => "\e[36m",
    'magenta'  => "\e[35m",
];

function c(string ...$nomes): string
{
    return implode('', array_map(fn($n) => C[$n] ?? '', $nomes));
}

function rst(): string { return C['rst']; }

function linha(string $cor, string $icone, string $texto): void
{
    echo c('bold', $cor) . "  $icone $texto\n" . rst();
}

function ok(string $texto): void    { linha('verde',    '✓', $texto); }
function erro(string $texto): void  { linha('vermelho', '✗', $texto); }
function aviso(string $texto): void { linha('amarelo',  '⚠', $texto); }
function info(string $texto): void  { linha('fverde',   'ℹ', $texto); }

function detalhe(string $texto): void
{
    echo c('bold', 'amarelo') . "    $texto\n" . rst();
}

function muelBanner(): void
{
    echo c('branco') . "
  " . c('branco') . "Muel SS Android " . c('ciano') . "Scanner de Elite" . c('branco') . "
  " . c('cinza') . "Análise de Segurança Avançada" . c('branco') . "

  ███╗   ███╗██╗   ██╗███████╗██╗     ███████╗███████╗
  ████╗ ████║██║   ██║██╔════╝██║     ██╔════╝██╔════╝
  ██╔████╔██║██║   ██║█████╗  ██║     ███████╗███████╗
  ██║╚██╔╝██║██║   ██║██╔══╝  ██║     ╚════██║╚════██║
  ██║ ╚═╝ ██║╚██████╔╝███████╗███████╗███████║███████║
  ╚═╝     ╚═╝ ╚═════╝ ╚══════╝╚══════╝╚══════╝╚══════╝

  " . c('ciano') . "Coded By: Muel | Version: 1.0" . rst() . "\n\n";
}

function adb(string $cmd): string {
    return shell_exec("adb $cmd 2>&1") ?? "";
}

// --- Detecções ---

function scanSystem(): void {
    info("Iniciando varredura do sistema...");

    // Root
    $su = adb("shell which su");
    if (!empty($su) && strpos($su, "not found") === false) {
        erro("ROOT DETECTADO: " . trim($su));
    } else {
        ok("Dispositivo sem Root visível.");
    }

    // Frameworks
    $packages = adb("shell pm list packages");
    $suspects = ['xposed', 'lsposed', 'edxp', 'magisk', 'lucky', 'gameguardian'];
    foreach ($suspects as $s) {
        if (stripos($packages, $s) !== false) {
            erro("APP SUSPEITO: " . $s);
        }
    }

    // Data e Hora
    $autoTime = adb("shell settings get global auto_time");
    if (trim($autoTime) === "0") {
        aviso("Bypass de Data/Hora: Automático desativado.");
    }

    // Último App Desinstalado
    info("Verificando última desinstalação...");
    $logs = adb("shell \"logcat -d | grep -i 'removed' | tail -n 1\"");
    if (!empty($logs)) {
        detalhe("Último log de remoção: " . trim($logs));
    } else {
        $dump = adb("shell dumpsys package | grep -i 'removed' | head -n 1");
        if (!empty($dump)) {
            detalhe("Registro de desinstalação: " . trim($dump));
        } else {
            ok("Nenhuma desinstalação recente registrada.");
        }
    }
}

function scanFiles(): void {
    info("Verificando arquivos de jogo e trapaças...");
    
    $paths = [
        "/sdcard/Android/obb/com.dts.freefireth",
        "/sdcard/Android/data/com.dts.freefireth/files/contentcache",
        "/sdcard/MT2",
        "/sdcard/Download/ModMenu"
    ];

    foreach ($paths as $path) {
        $check = adb("shell ls $path");
        if (strpos($check, "No such") === false && !empty($check)) {
            aviso("Diretório/Arquivo encontrado: $path");
        }
    }
}

// --- Execução Principal ---

muelBanner();

echo c('bold', 'vermelho') . "
  ╔══════════════════════════════════════════════════════════════╗
  ║           ⚠  SCANNER MUEL SS — EM EXECUÇÃO  ⚠              ║
  ╚══════════════════════════════════════════════════════════════╝
" . rst() . "\n";

scanSystem();
echo "\n";
scanFiles();

echo "\n" . c('bold', 'verde') . "  → Varredura concluída. Muel SS finalizado.\n" . rst();
