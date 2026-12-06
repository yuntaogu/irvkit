<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Maintainer-only exporter. Reads source; writes a NEW sibling directory. Never touches a database.
function removeExportStage(string $path): void {
    foreach (new FilesystemIterator($path,FilesystemIterator::SKIP_DOTS) as $item) {
        if ($item->isDir() && !$item->isLink()) removeExportStage($item->getPathname());
        else unlink($item->getPathname());
    }
    rmdir($path);
}
function exportExcluded(string $relative): bool {
    $parts=explode('/',str_replace('\\','/',$relative)); $name=end($parts);
    foreach ($parts as $part) {
        if (in_array($part,['.git','.run','.codex','.agents','.aws','vendor','node_modules','storage','logs','backups','exports','DerivedData','build','Pods','Carthage','xcuserdata','.idea','.vscode','__pycache__'],true)) return true;
    }
    if (str_starts_with($name,'.env') && $name!=='.env.example') return true;
    if (in_array($name,['.DS_Store','Thumbs.db','Development.local.xcconfig','admin_credentials.txt'],true)) return true;
    if (preg_match('/(?:credentials?|secrets?|passwords?)(?:\.|$)/i',$name)) return true;
    if (preg_match('/\.(?:log|pid|bak|backup|old|tmp|swp|zip|tar|gz|sqlitedb|sqlite|db|key|pem|p8|p12|pfx|mobileprovision|xcuserstate)$/i',$name)) return true;
    if (str_ends_with($relative,'/config/local.php')) return true;
    // Only reviewed installer SQL is released; never package ad-hoc dumps.
    if (str_ends_with(strtolower($name),'.sql')) {
        return !in_array($relative,['irvkit-server/database/schema.sql','irvkit-server/database/seed.sql'],true)
            && !str_contains($relative,'/Migrations/');
    }
    return false;
}
function knownLocalSecrets(string $root): array {
    $values=[];
    // Values stay in memory. Do not copy or print local configuration contents.
    foreach (['irvkit-server/.env','clients/irvkit-web-php/.env','clients/irvkit-web-php/admin/.env'] as $file) {
        if (!is_file("$root/$file")) continue;
        foreach (file("$root/$file",FILE_IGNORE_NEW_LINES) as $line) {
            if (!preg_match('/^\s*([A-Z0-9_]*(?:PASS|PASSWORD|SECRET|TOKEN|PRIVATE_KEY)[A-Z0-9_]*)\s*=\s*(.*)$/',$line,$m)) continue;
            $value=trim($m[2]);
            if (str_starts_with($value,'"') && str_ends_with($value,'"')) $value=stripcslashes(substr($value,1,-1));
            elseif (str_starts_with($value,"'") && str_ends_with($value,"'")) $value=substr($value,1,-1);
            else $value=preg_replace('/\s+#.*$/','',$value);
            if (strlen($value)>=6 && !preg_match('/^(?:change_me|your_|test_|example|placeholder)/i',$value)) $values[]=$value;
        }
    }
    return array_unique($values);
}

/** Configuration review reads text only: it never includes/executes PHP config. */
function configurationFile(string $relative): bool {
    $name=basename($relative);$extension=strtolower(pathinfo($relative,PATHINFO_EXTENSION));
    if (in_array($relative,['EXPORT-MANIFEST.json','CONFIG-REVIEW.html'],true)) return false;
    if ($name==='.env.example' || $name==='.gitignore' || $name==='project.pbxproj') return true;
    if (in_array($extension,['json','lock','yaml','yml','toml','ini','conf','properties','plist','xcconfig','xcscheme','xcworkspacedata','entitlements','xcprivacy'],true)) return true;
    if (preg_match('~(?:^|/)(?:config|Config)(?:/|$)~',$relative)) return true;
    if ($extension==='php' && (str_contains($relative,'/routes/') || preg_match('/^routes(?:[._-]|$)/i',$name))) return true;
    if (preg_match('/(?:^|[._-])config(?:[._-]|$)/i',$name)) return true;
    return in_array($relative,[
        'clients/irvkit-web-php/app/AppConfig.php',
        'clients/irvkit-app-ios/Core/AppConfig.swift',
        'clients/irvkit-app-ios/Core/Network/APIEndpoints.swift',
        'scripts/dev.sh','scripts/install.php',
    ],true);
}
/** Red means review before use, not that a clean placeholder is a leaked secret. */
function configurationNeedsAttention(string $line): bool {
    return (bool) preg_match('/^\s*(?:DB_[A-Z0-9_]+|JWT_SECRET|DEV_GATE_KEY|DEV_GATE_ENABLED|API_BASE(?:_URL)?|IRVKIT_API_BASE_URL|APP_BASE|APP_URL|APP_ENV|APP_DEBUG|LOG_LEVEL|CORS_ALLOWED_ORIGINS)\s*=/',$line);
}
function configurationHtml(string $content): string {
    return implode("\n",array_map(static function(string $line): string {
        $safe=htmlspecialchars($line,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        return configurationNeedsAttention($line)?'<span class="attention">'.$safe.'</span>':$safe;
    },explode("\n",$content)));
}
function exportManifest(string $directory): void {
    $entries=[];
    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory,FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $entry) {
        if ($entry->isLink() || !$entry->isFile()) continue;
        $relative=substr($entry->getPathname(),strlen($directory)+1);
        if (in_array($relative,['EXPORT-MANIFEST.json','CONFIG-REVIEW.html'],true)) continue;
        $entries[$relative]=['bytes'=>$entry->getSize(),'sha256'=>hash_file('sha256',$entry->getPathname())];
    }
    ksort($entries,SORT_STRING);
    $data=['kind'=>'irvkit-clean-export','format_version'=>1,'created_utc'=>gmdate('c'),'files'=>$entries];
    file_put_contents($directory.'/EXPORT-MANIFEST.json',json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL);
}
function reviewConfiguration(string $directory, array $secrets, string $displayDirectory): array {
    $manifestFile=$directory.'/EXPORT-MANIFEST.json';
    if (!is_file($manifestFile)) throw new RuntimeException('Review requires a clean export created by the current exporter (EXPORT-MANIFEST.json missing).');
    $manifest=json_decode(file_get_contents($manifestFile),true,512,JSON_THROW_ON_ERROR);
    if (($manifest['kind']??'')!=='irvkit-clean-export') throw new RuntimeException('Not a recognized clean export.');
    $candidates=[];
    // Skip Git/dependency caches, but detect private .env files anywhere in source.
    $filter=new RecursiveCallbackFilterIterator(new RecursiveDirectoryIterator($directory,FilesystemIterator::SKIP_DOTS),static function($entry):bool {
        if ($entry->isLink()) return false;
        return !$entry->isDir() || !in_array($entry->getFilename(),['.git','vendor','node_modules','DerivedData','build','xcuserdata','.run','logs','storage'],true);
    });
    foreach (new RecursiveIteratorIterator($filter) as $entry) {
        if (!$entry->isFile()) continue;
        $relative=substr($entry->getPathname(),strlen($directory)+1);
        if (exportExcluded($relative)) throw new RuntimeException('Review stopped: private/runtime file found in exported source: '.$relative.'. Value not displayed.');
        if (!configurationFile($relative)) continue;
        $bytes=file_get_contents($entry->getPathname());
        foreach ($secrets as $secret) if (str_contains($bytes,$secret)) throw new RuntimeException('Review stopped: local credential detected in '.$relative.'. Value not displayed.');
        if (preg_match('/-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----/',$bytes)) throw new RuntimeException('Review stopped: private key detected in '.$relative);
        // A reviewed example must remain a template, not become someone's live config.
        if (basename($relative)==='.env.example') {
            foreach (preg_split('/\R/',$bytes) as $line) {
                if (!preg_match('/^\s*[A-Z0-9_]*(?:PASS|PASSWORD|SECRET|TOKEN|PRIVATE_KEY)[A-Z0-9_]*\s*=\s*(.*)$/',$line,$m)) continue;
                $value=trim($m[1]);$value=trim($value,"\"'");
                if ($value!=='' && !preg_match('/^(?:your_|change_me|example|placeholder|<)/i',$value)) throw new RuntimeException('Review stopped: non-placeholder secret in '.$relative.'. Value not displayed.');
            }
        }
        $hash=hash('sha256',$bytes);
        $candidates[$relative]=['content'=>$bytes,'sha256'=>$hash,'changed'=>!isset($manifest['files'][$relative]) || $manifest['files'][$relative]['sha256']!==$hash];
    }
    // Keep the safety checks above broad, but display only connection/credential templates.
    $keyFiles = [
        'irvkit-server/.env.example',
        'clients/irvkit-web-php/.env.example',
        'clients/irvkit-web-php/admin/.env.example',
        'clients/irvkit-app-ios/Config/Development.xcconfig',
    ];
    $candidates = array_intersect_key($candidates, array_flip($keyFiles));
    ksort($candidates,SORT_STRING);
    $escape=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $count=count($candidates);
    $html='<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Irvkit key configuration review</title>';
    $html.='<style>body{font:15px/1.6 system-ui,sans-serif;margin:0;background:#f5f8fc;color:#203651}main{max-width:1100px;margin:auto;padding:32px 24px}h1{margin:0 0 12px}input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #cbd8e6;border-radius:8px;margin:18px 0}details{background:white;border:1px solid #dfe8f3;border-radius:8px;margin:12px 0}summary{cursor:pointer;padding:14px;overflow-wrap:anywhere;font-weight:600}pre{border-top:1px solid #e6edf5;margin:0;padding:16px;overflow:auto;font:12px/1.6 ui-monospace,monospace}.muted{color:#6b7e96}.changed,.attention{color:#b42332}.attention{font-weight:600}button{padding:8px 14px;cursor:pointer;margin-right:8px}small{display:block;padding:0 14px 12px;overflow-wrap:anywhere}</style><main>';
    $html.='<h1>Irvkit · Key configuration review</h1><div class="muted">'.$count.' key files · Database, password/key placeholders, and API addresses only.</div><p>'.$escape($displayDirectory).'</p>';
    $html.='<p>Live credentials, generated local device addresses, uploaded files and database rows are excluded. Database installation uses schema.sql and optional synthetic demo.php. Check DB_DSN, DB_USER, DB_PASS, JWT_SECRET, DEV_GATE_KEY and client API addresses. Empty secrets or explicit placeholders are expected; each installer creates its own private values. Routes, source code, Xcode metadata and dependency lockfiles are not displayed.</p>';
    $html.='<p class="attention">Red = check before use: database credentials, secrets, server addresses and development settings. Empty secrets and placeholders are expected in a clean export.</p>';
    $html.='<input id="filter" aria-label="Filter configuration files" placeholder="Filter by path or content…"><button id="expand">Expand visible files</button><button id="collapse">Collapse all</button>';
    foreach ($candidates as $path=>$item) {
        $html.='<details><summary>'.$escape($path).($item['changed']?' <span class="changed">(changed since export)</span>':'').'</summary><small class="muted">SHA-256 '.$item['sha256'].'</small><pre>'.configurationHtml($item['content']).'</pre></details>';
    }
    $html.='<script>const files=[...document.querySelectorAll("details")];document.querySelector("#filter").addEventListener("input",e=>{const q=e.target.value.toLowerCase();files.forEach(f=>f.hidden=!f.textContent.toLowerCase().includes(q))});document.querySelector("#expand").onclick=()=>files.filter(f=>!f.hidden).forEach(f=>f.open=true);document.querySelector("#collapse").onclick=()=>files.forEach(f=>f.open=false);</script></main></html>';
    file_put_contents($directory.'/CONFIG-REVIEW.html',$html);
    return $candidates;
}
function displayConfiguration(array $files, string $directory): void {
    echo "\n=== KEY CONFIGURATION REVIEW (".count($files)." files) ===\n";
    $color=getenv('FORCE_COLOR')==='1' || (getenv('NO_COLOR')===false && function_exists('stream_isatty') && stream_isatty(STDOUT));
    $notice='CHECK: database credentials, secrets, server addresses and development settings. Empty secrets/placeholders are expected.';
    echo ($color?"\033[31m".$notice."\033[0m":$notice)."\n";
    foreach ($files as $path=>$item) {
        echo "\n--- ".$path.($item['changed']?' [changed since export]':'')." ---\n";
        // Remove terminal control sequences from text display; HTML output is escaped separately.
        $content=preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/','',$item['content']);
        foreach (explode("\n",$content) as $line) {
            echo ($color && configurationNeedsAttention($line)?"\033[31m".$line."\033[0m":$line)."\n";
        }
    }
    echo "\nBrowser review: $directory/CONFIG-REVIEW.html\n";
    echo "Inventory/checksums: $directory/EXPORT-MANIFEST.json\n";
}

$stage=null;
try {
    $root=realpath(dirname(__DIR__));
    if (($argv[1]??'')==='--help' || count($argv)<2) {
        echo "Export + show key configuration templates: php scripts/export-clean.php /absolute/path/to/new-export\n";
        echo "Review an existing clean export: php scripts/export-clean.php --review /absolute/path/to/export\n";
        echo "Maintainer-only. Export never overwrites a destination or changes the source/database.\n";
        exit(count($argv)>=2?0:1);
    }
    if ($argv[1]==='--review') {
        if (count($argv)!==3) throw new RuntimeException('Usage: php scripts/export-clean.php --review /absolute/path/to/export');
        if (!file_exists($argv[2])) throw new RuntimeException('Review directory does not exist: '.$argv[2].'. Run an export first, or select an existing clean export directory.');
        $directory=realpath($argv[2]);
        if ($directory===false || !is_dir($directory)) throw new RuntimeException('Review path must be a directory, not a file.');
        if (str_starts_with($directory,$root.'/') || str_starts_with($root,$directory.'/')) throw new RuntimeException('Review must target an exported copy outside the working project.');
        $files=reviewConfiguration($directory,knownLocalSecrets($root),$directory);
        displayConfiguration($files,$directory);
        exit(0);
    }
    if (count($argv)!==2) throw new RuntimeException('Expected a new output directory, or --review plus an existing clean export.');
    $destination=rtrim($argv[1],'/');
    if (!str_starts_with($destination,'/')) throw new RuntimeException('Use an absolute destination path.');
    $parent=realpath(dirname($destination));$name=basename($destination);
    if ($parent===false || in_array($name,['.','..',''],true)) throw new RuntimeException('Destination parent must exist.');
    $destination=$parent.'/'.$name;
    if ($destination===$root || str_starts_with($destination,$root.'/') || str_starts_with($root,$destination.'/')) throw new RuntimeException('Destination must be outside the source project.');
    if (file_exists($destination) || is_link($destination)) throw new RuntimeException('Destination already exists; nothing was overwritten.');
    $stage=$destination.'.export-'.bin2hex(random_bytes(5));mkdir($stage,0755);
    $secrets=knownLocalSecrets($root);$copied=0;$skipped=0;$scrubbed=0;
    $roots=['README.md','LICENSE','.gitignore','docs','scripts','irvkit-server','clients'];
    $copy=function(string $relative) use (&$copy,$root,$stage,$secrets,&$copied,&$skipped,&$scrubbed): void {
        $source="$root/$relative";
        if (!file_exists($source)) return;
        if (is_link($source) || exportExcluded($relative)) {$skipped++;return;}
        if (is_dir($source)) {
            // An open Xcode window may recreate an old name with workspace/user state only.
            if (str_ends_with($source,'.xcodeproj') && !is_file($source.'/project.pbxproj')) { $skipped++; return; }
            if (!is_dir("$stage/$relative"))mkdir("$stage/$relative",0755,true);
            foreach (new FilesystemIterator($source,FilesystemIterator::SKIP_DOTS) as $entry) $copy($relative.'/'.$entry->getFilename());
            return;
        }
        $bytes=file_get_contents($source);
        if ($bytes===false)throw new RuntimeException('Cannot read '.$relative);
        if (str_ends_with($relative,'project.pbxproj')) {
            $bytes=preg_replace('/^\h*DEVELOPMENT_TEAM\h*=.*;\R/m','',$bytes,-1,$removed);
            $scrubbed+=$removed;
        }
        foreach ($secrets as $secret) if (str_contains($bytes,$secret)) throw new RuntimeException('A local credential was detected in '.$relative.'. Export aborted; value not displayed.');
        if (preg_match('/-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----/',$bytes)) throw new RuntimeException('Private key detected in '.$relative.'. Export aborted.');
        if (preg_match('/\bAKIA[A-Z0-9]{16}\b/',$bytes)) throw new RuntimeException('Possible access key detected in '.$relative.'. Export aborted.');
        if (!is_dir(dirname("$stage/$relative")))mkdir(dirname("$stage/$relative"),0755,true);
        if (file_put_contents("$stage/$relative",$bytes)!==strlen($bytes))throw new RuntimeException('Incomplete copy: '.$relative);
        chmod("$stage/$relative",is_executable($source)?0755:0644);$copied++;
    };
    foreach ($roots as $path)$copy($path);
    foreach (['README.md','scripts/install.php','scripts/dev.sh','irvkit-server/.env.example','irvkit-server/database/schema.sql','irvkit-server/database/demo.php','irvkit-server/composer.lock','clients/irvkit-app-ios/Config/Development.xcconfig','clients/irvkit-app-ios/Config/Debug-Info.plist','clients/irvkit-app-ios/Irvkit.xcodeproj/project.pbxproj','clients/irvkit-app-ios/Irvkit.xcodeproj/xcshareddata/xcschemes/Irvkit.xcscheme'] as $required) {
        if (!is_file("$stage/$required"))throw new RuntimeException('Required release file missing: '.$required);
    }
    mkdir("$stage/irvkit-server/storage/avatars",0755,true);
    file_put_contents("$stage/irvkit-server/storage/avatars/.gitkeep",'');
    exportManifest($stage);
    $configurations=reviewConfiguration($stage,$secrets,$destination);
    if (!rename($stage,$destination))throw new RuntimeException('Could not finalize export.');$stage=null;
    echo "Clean project exported to: $destination\n";
    echo "$copied files copied; $skipped private/runtime entries excluded; $scrubbed personal signing settings removed from the copy.\n";
    echo "No .env, Git history, vendor dependencies, uploaded avatars, logs, database rows or local backups were exported.\n";
    echo "Next: review the configurations below or open CONFIG-REVIEW.html, then initialize Git in the exported directory.\n";
    displayConfiguration($configurations,$destination);
} catch (Throwable $error) {
    if ($stage!==null && is_dir($stage))removeExportStage($stage);
    fwrite(STDERR,'Export failed: '.$error->getMessage().PHP_EOL);exit(1);
}
